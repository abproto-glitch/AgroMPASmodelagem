import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
import mirror_param as M

plt.rcParams.update({'font.family':'serif','font.size':10,'axes.linewidth':0.8,'pdf.fonttype':42,'ps.fonttype':42})

A1={'S1':1.0}; W=6000.0; Kc=20000.0
def precision_ha(r): return sum(v for (i,s),v in r['g'].items())

# dense credit grid
tetos=list(range(20000,62001,1000))
obj=[]; prec=[]
for tv in tetos:
    r=M.solve(A1,W,Kc,float(tv))
    obj.append(r['obj']/1000.0)          # R$ mil
    prec.append(precision_ha(r))

fig,ax1=plt.subplots(figsize=(6.0,3.6))
x=[t/1000.0 for t in tetos]
l1,=ax1.plot(x,obj,color='#1b4965',lw=2.0,label='Resultado econômico')
ax1.set_xlabel(r'Teto de crédito Pronaf $\overline{\mathrm{CR}}$ (R\$ mil)')
ax1.set_ylabel(r'Resultado econômico (R\$ mil)',color='#1b4965')
ax1.tick_params(axis='y',labelcolor='#1b4965')
ax1.set_xlim(20,62); ax1.grid(True,alpha=0.25,lw=0.6)

ax2=ax1.twinx()
l2,=ax2.plot(x,prec,color='#bc4749',lw=2.0,ls='--',label='Área sob precisão')
ax2.set_ylabel('Área sob precisão (ha)',color='#bc4749')
ax2.tick_params(axis='y',labelcolor='#bc4749')
ax2.set_ylim(-0.05,1.1)

# threshold band ~ R$30-42k
ax1.axvspan(30,42,color='#f4a261',alpha=0.18)
ax1.annotate('limiar de adoção',xy=(36,ax1.get_ylim()[0]+0.5*(ax1.get_ylim()[1]-ax1.get_ylim()[0])),
             ha='center',va='center',fontsize=8.5,color='#7a4f10')

ax1.legend(handles=[l1,l2],loc='lower right',fontsize=8.5,frameon=True,framealpha=0.9)
fig.tight_layout()
fig.savefig('fig_credito.pdf',bbox_inches='tight')
print("fig_credito.pdf gerado. Pontos-chave:")
for tv,o,p in zip(tetos,obj,prec):
    if tv in (30000,33000,35000,40000,42000,50000):
        print("  teto=%5d  obj=%.1f mil  precisao=%.3f ha"%(tv,o,p))
