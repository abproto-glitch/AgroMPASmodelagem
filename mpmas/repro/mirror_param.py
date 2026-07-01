import math, pulp

# ---- Parametros REAIS do caso familiar (identicos ao mirror_familiar validado) ----
kits={'gota250':(0.025,350.0,1500.0),'gota500':(0.05,650.0,1500.0),'gotaHectare':(1.0,10000.0,1500.0)} # cap,cost,sigma
sensors={'umidadeSolo':(0.5,300.0),'umidadeSoloPro':(1.0,500.0)} # kappa,cost
cost={'tomate':50000.0,'alface':18000.0}; ypot={'tomate':80.0,'alface':25.0}
sell={'tomate':2000.0,'alface':1200.0}; req={'tomate':5000.0,'alface':2500.0}
pbuy={'tomate':2000.0,'alface':1200.0}; cons={'tomate':0.0,'alface':0.0}
beta={'tomate':18.0,'alface':2.5}
cw=0.30; ce=0.50; disc=1.0; rho=0.05; eta=0.0; kw=0.1; ku=0.05
I=['tomate','alface']

def solve(Asec, W, Kcap, teto, lp_out=None, dump=False):
    """Asec: dict sectorId->area. Mirrors the validated PHP catalog algebra."""
    K=['F1']; T=['T1']; S=list(Asec.keys())
    A={('F1','T1',s):Asec[s] for s in S}
    Wd={('F1','T1'):W}; CAP={('F1','T1'):Kcap}; ceil_cr={('F1','T1'):teto}
    def ta(k,t): return sum(A[(k,t,s)] for s in S)
    coeffs={}; cons_list=[]; bounds={}; binaries=[]; generals=[]; order=[]
    def addv(n,lb=0.0,ub=None,typ='continuous'):
        order.append(n)
        if typ=='binary': binaries.append(n)
        elif typ=='integer': generals.append(n); bounds[n]=(lb,ub)
        else: bounds[n]=(lb,ub)
    def add(d,v,val): d[v]=d.get(v,0.0)+val
    def C(n,c,o,r): cons_list.append((n,c,o,r))
    for k in K:
     for t in T:
       addv(f"cr_{k}_{t}",0.0,ceil_cr[(k,t)]); addv(f"sav_{k}_{t}"); addv(f"e_{k}_{t}")
       area=ta(k,t)
       for j in kits:
         cap=kits[j][0]; ub=math.ceil(area/cap) if cap>0 else 0
         addv(f"z_{j}_{k}_{t}",typ='binary'); addv(f"mkit_{j}_{k}_{t}",0.0,float(ub),'integer')
         for s in S: addv(f"a_{j}_{k}_{t}_{s}")
       for d in sensors:
         kp=sensors[d][0]; ub=math.ceil(area/kp) if kp>0 else 0
         addv(f"ysen_{d}_{k}_{t}",typ='binary'); addv(f"iot_{d}_{k}_{t}",0.0,float(ub),'integer')
       for s in S: addv(f"w_{k}_{t}_{s}")
       for i in I:
         addv(f"qsell_{i}_{k}_{t}"); addv(f"qbuy_{i}_{k}_{t}")
         for s in S: addv(f"x_{i}_{k}_{t}_{s}"); addv(f"Y_{i}_{k}_{t}_{s}"); addv(f"g_{i}_{k}_{t}_{s}")
    for k in K:
     for t in T:
       for i in I:
         add(coeffs,f"qsell_{i}_{k}_{t}",disc*sell[i]); add(coeffs,f"qbuy_{i}_{k}_{t}",-disc*pbuy[i])
         for s in S: add(coeffs,f"x_{i}_{k}_{t}_{s}",-disc*cost[i])
       for s in S: add(coeffs,f"w_{k}_{t}_{s}",-disc*cw)
       add(coeffs,f"e_{k}_{t}",-disc*ce)
       for j in kits: add(coeffs,f"mkit_{j}_{k}_{t}",-disc*kits[j][1])
       for d in sensors: add(coeffs,f"iot_{d}_{k}_{t}",-disc*sensors[d][1])
       add(coeffs,f"cr_{k}_{t}",-disc*rho); add(coeffs,f"sav_{k}_{t}",disc*eta)
    for k in K:
     for t in T:
      area=ta(k,t)
      for s in S: C(f"land_{k}_{t}_{s}",{f"x_{i}_{k}_{t}_{s}":1.0 for i in I},'<=',A[(k,t,s)])
      C(f"water_{k}_{t}",{f"w_{k}_{t}_{s}":1.0 for s in S},'<=',Wd[(k,t)])
      for s in S:
        c={f"w_{k}_{t}_{s}":-1.0}
        for i in I: add(c,f"x_{i}_{k}_{t}_{s}",req[i])
        for j in kits: add(c,f"a_{j}_{k}_{t}_{s}",-kits[j][2])
        C(f"water_demand_{k}_{t}_{s}",c,'<=',0.0)
      C(f"kit_sel_{k}_{t}",{f"z_{j}_{k}_{t}":1.0 for j in kits},'<=',1.0)
      for j in kits:
        cap=kits[j][0]; ub=math.ceil(area/cap) if cap>0 else 0
        C(f"kit_units_{j}_{k}_{t}",{f"mkit_{j}_{k}_{t}":1.0,f"z_{j}_{k}_{t}":-float(ub)},'<=',0.0)
      for j in kits:
        c={f"mkit_{j}_{k}_{t}":-kits[j][0]}
        for s in S: add(c,f"a_{j}_{k}_{t}_{s}",1.0)
        C(f"kit_cap_{j}_{k}_{t}",c,'<=',0.0)
      for s in S:
        c={}
        for j in kits: add(c,f"a_{j}_{k}_{t}_{s}",1.0)
        for i in I: add(c,f"x_{i}_{k}_{t}_{s}",-1.0)
        C(f"drip_cov_{k}_{t}_{s}",c,'<=',0.0)
      C(f"sen_sel_{k}_{t}",{f"ysen_{d}_{k}_{t}":1.0 for d in sensors},'<=',1.0)
      for d in sensors:
        kp=sensors[d][0]; ub=math.ceil(area/kp) if kp>0 else 0
        C(f"sen_units_{d}_{k}_{t}",{f"iot_{d}_{k}_{t}":1.0,f"ysen_{d}_{k}_{t}":-float(ub)},'<=',0.0)
      cc={}
      for i in I:
        for s in S: add(cc,f"g_{i}_{k}_{t}_{s}",1.0)
      for d in sensors: add(cc,f"iot_{d}_{k}_{t}",-sensors[d][0])
      C(f"sensor_cov_{k}_{t}",cc,'<=',0.0)
      for i in I:
        for s in S: C(f"yield_cap_{i}_{k}_{t}_{s}",{f"Y_{i}_{k}_{t}_{s}":1.0,f"x_{i}_{k}_{t}_{s}":-ypot[i],f"g_{i}_{k}_{t}_{s}":-beta.get(i,0)},'<=',0.0)
      for s in S:
        for i in I:
          C(f"prec_x_{i}_{k}_{t}_{s}",{f"g_{i}_{k}_{t}_{s}":1.0,f"x_{i}_{k}_{t}_{s}":-1.0},'<=',0.0)
          ca={f"g_{i}_{k}_{t}_{s}":1.0}
          for j in kits: add(ca,f"a_{j}_{k}_{t}_{s}",-1.0)
          C(f"prec_a_{i}_{k}_{t}_{s}",ca,'<=',0.0)
      for i in I:
        c={f"qsell_{i}_{k}_{t}":1.0}
        for s in S: add(c,f"Y_{i}_{k}_{t}_{s}",-1.0)
        C(f"sales_{i}_{k}_{t}",c,'<=',0.0)
      for i in I:
        c={f"qbuy_{i}_{k}_{t}":1.0,f"qsell_{i}_{k}_{t}":-1.0}
        for s in S: add(c,f"Y_{i}_{k}_{t}_{s}",1.0)
        C(f"balance_{i}_{k}_{t}",c,'>=',cons[i])
      c={}
      for i in I:
        for s in S: add(c,f"x_{i}_{k}_{t}_{s}",cost[i])
      for j in kits: add(c,f"mkit_{j}_{k}_{t}",kits[j][1])
      for d in sensors: add(c,f"iot_{d}_{k}_{t}",sensors[d][1])
      c[f"sav_{k}_{t}"]=1.0; c[f"cr_{k}_{t}"]=-1.0
      C(f"capital_{k}_{t}",c,'<=',CAP[(k,t)])
      c={f"e_{k}_{t}":1.0}
      for s in S:
        add(c,f"w_{k}_{t}_{s}",-kw)
        for j in kits: add(c,f"a_{j}_{k}_{t}_{s}",-ku)
      C(f"energy_{k}_{t}",c,'=',0.0)
    m=pulp.LpProblem("cat",pulp.LpMaximize); V={}
    for n,(lb,ub) in bounds.items(): V[n]=pulp.LpVariable(n,lb,ub,cat=('Integer' if n in generals else 'Continuous'))
    for n in binaries: V[n]=pulp.LpVariable(n,cat='Binary')
    m+=pulp.lpSum(co*V[v] for v,co in coeffs.items())
    op={'<=':lambda e,r:e<=r,'>=':lambda e,r:e>=r,'=':lambda e,r:e==r}
    for n,c,o,r in cons_list: m+=op[o](pulp.lpSum(co*V[v] for v,co in c.items()),r),n
    m.solve(pulp.PULP_CBC_CMD(msg=0))
    val=lambda n: (pulp.value(V[n]) or 0.0)
    res={'status':pulp.LpStatus[m.status],'obj':pulp.value(m.objective),
         'kit':[j for j in kits if val(f"z_{j}_F1_T1")>0.5],
         'mkit':{j:round(val(f"mkit_{j}_F1_T1")) for j in kits if val(f"mkit_{j}_F1_T1")>0.5},
         'sensor':[d for d in sensors if val(f"ysen_{d}_F1_T1")>0.5],
         'niot':{d:round(val(f"iot_{d}_F1_T1")) for d in sensors if val(f"iot_{d}_F1_T1")>0.5},
         'cr':round(val("cr_F1_T1"),1),
         'x':{(i,s):round(val(f"x_{i}_F1_T1_{s}"),3) for i in I for s in S if val(f"x_{i}_F1_T1_{s}")>1e-6},
         'g':{(i,s):round(val(f"g_{i}_F1_T1_{s}"),3) for i in I for s in S if val(f"g_{i}_F1_T1_{s}")>1e-6},
         'a':{(j,s):round(val(f"a_{j}_F1_T1_{s}"),3) for j in kits for s in S if val(f"a_{j}_F1_T1_{s}")>1e-6},
         'w':{s:round(val(f"w_F1_T1_{s}"),1) for s in S},
         'Y':{(i,s):round(val(f"Y_{i}_F1_T1_{s}"),2) for i in I for s in S if val(f"Y_{i}_F1_T1_{s}")>1e-6}}
    return res

# 1) sanity: single sector must reproduce 132249.98
r1=solve({'S1':1.0},6000.0,20000.0,60000.0)
print("SINGLE S1=1.0:", "obj=%.2f"%r1['obj'], "kit",r1['kit'],r1['mkit'],"sensor",r1['sensor'],r1['niot'],"cr",r1['cr'])
print("   x",r1['x']," g",r1['g'])

print("\n=== EXPLORACAO 2 TALHOES (W=6000, K=20000, teto=60000) ===")
for s2 in [0.5, 0.75, 1.0]:
    r=solve({'S1':1.0,'S2':s2},6000.0,20000.0,60000.0)
    At=1.0+s2
    print(f"\nS1=1.0 S2={s2} (total {At} ha): obj=%.2f  cr=%.0f"%(r['obj'],r['cr']))
    print("   kit",r['kit'],r['mkit']," sensor",r['sensor'],r['niot'])
    print("   x",r['x'])
    print("   g(precisao)",r['g'])
    print("   a(gotej)",r['a']," w",r['w'])
