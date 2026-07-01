import mirror_param as M

base_beta=dict(M.beta); base_kits=dict(M.kits); base_sell=dict(M.sell)
A1={'S1':1.0}; W=6000.0; Kc=20000.0; teto=60000.0

def reset():
    M.beta.update(base_beta); M.kits.update(base_kits); M.sell.update(base_sell)

def precision_ha(r):
    return round(sum(v for (i,s),v in r['g'].items()),3)

print("=== BASE (ref 1 ha) ===")
reset(); r=M.solve(A1,W,Kc,teto)
print("obj=%.2f  precisao=%.3f ha  adota=%s"%(r['obj'],precision_ha(r), 'sim' if precision_ha(r)>1e-6 else 'NAO'))

print("\n=== M2a: sensibilidade beta_tomate (base 18 = +22,5%) ===")
for b in [0.0, 4.5, 9.0, 13.5, 18.0, 22.5, 27.0]:
    reset(); M.beta['tomate']=b
    r=M.solve(A1,W,Kc,teto)
    print("  beta=%5.1f (%4.1f%%): obj=%10.2f  precisao=%.3f ha  %s"%(
        b, 100*b/80.0, r['obj'], precision_ha(r), 'adota' if precision_ha(r)>1e-6 else 'NAO ADOTA'))

print("\n=== M2b: sensibilidade sigma (base 1500 = 30% de 5000) ===")
for sg in [0.0, 750.0, 1125.0, 1500.0, 1875.0, 2250.0]:
    reset()
    for j in M.kits: M.kits[j]=(M.kits[j][0],M.kits[j][1],sg)
    r=M.solve(A1,W,Kc,teto)
    print("  sigma=%6.1f (%4.1f%%): obj=%10.2f  precisao=%.3f ha  %s"%(
        sg, 100*sg/5000.0, r['obj'], precision_ha(r), 'adota' if precision_ha(r)>1e-6 else 'NAO ADOTA'))

print("\n=== M2c: sensibilidade preco_tomate (base 2000) ===")
for p in [1400.0, 1600.0, 1800.0, 2000.0, 2200.0, 2400.0, 2600.0]:
    reset(); M.sell['tomate']=p; M.pbuy['tomate']=p
    r=M.solve(A1,W,Kc,teto)
    print("  p=%6.0f (%+d%%): obj=%10.2f  precisao=%.3f ha  %s"%(
        p, round(100*(p-2000)/2000), r['obj'], precision_ha(r), 'adota' if precision_ha(r)>1e-6 else 'NAO ADOTA'))

print("\n=== Curva crédito (finer, para figura M7 + limiar) ===")
reset()
for teto_v in [20000,25000,30000,35000,38000,40000,42000,45000,50000,55000,60000,70000]:
    r=M.solve(A1,W,Kc,float(teto_v))
    print("  teto=%6d: obj=%10.2f  precisao=%.3f ha  cr=%.0f"%(teto_v, r['obj'], precision_ha(r), r['cr']))
