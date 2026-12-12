"""Analisis tambahan untuk revisi naskah. Jalankan: python analisis_revisi.py (butuh numpy, scipy)."""
import csv,sys,random,collections,statistics as st,math,itertools,copy
from pathlib import Path
HERE=Path(__file__).resolve().parent;sys.path.insert(0,str(HERE));import c45
K=c45.CLASSES;A=c45.ATTRS;ORD={'Rendah':0,'Sedang':1,'Tinggi':2}
D=[dict(zip(['No']+A+['K'],r)) for r in csv.reader(open(HERE/'data_validasi_100_kasus.csv',encoding='utf-8-sig'))]
tr,te=D[:80],D[80:]
def folds(d,seed=42,n=10):
    random.seed(seed);F=[[] for _ in range(n)]
    for k in K:
        g=[r for r in d if r['K']==k];random.shuffle(g)
        for i,r in enumerate(g):F[i%n].append(r)
    return F
def c45p(m=2,cf=.25,pr=True,root=None):
    z={.10:1.2816,.25:.69,.50:0.0}[cf]
    def fit(d):
        c45.M=m;c45.CF=cf;c45.Z=z
        if root:
            t={'n':len(d),'dist':collections.Counter(r['K'] for r in d),'cls':c45.majority(d),'leaf':False,'attr':root,'children':{}}
            for v in sorted({r[root] for r in d}):
                ch=c45.build([r for r in d if r[root]==v],[a for a in A if a!=root],t['cls'])
                if pr:c45.prune(ch)
                t['children'][v]=ch
        else:
            t=c45.build(d,A)
            if pr:c45.prune(t)
        c45.M=2;c45.CF=.25;c45.Z=.69
        f=lambda r:c45.predict(t,r);f.t=t;return f
    return fit
def metr(pairs):
    cm=collections.Counter(pairs);N=len(pairs)
    acc=sum(cm[k,k] for k in K)/N
    P=[cm[k,k]/max(1,sum(cm[a,k] for a in K)) for k in K];R=[cm[k,k]/max(1,sum(cm[k,a] for a in K)) for k in K]
    # weighted kappa linear/quadratic
    def wk(p):
        o=sum(abs(ORD[a]-ORD[b])**p for a,b in pairs)/N
        ra=collections.Counter(a for a,b in pairs);cb=collections.Counter(b for a,b in pairs)
        e=sum(ra[a]*cb[b]*abs(ORD[a]-ORD[b])**p for a in K for b in K)/N/N
        return 1-o/e
    return dict(acc=acc,mp=sum(P)/3,mr=sum(R)/3,R=R,sed=R[1],wk1=wk(1),wk2=wk(2),two=sum(abs(ORD[a]-ORD[b])==2 for a,b in pairs),cm={k:[cm[k,j] for j in K] for k in K})
def cv(d,fit,seed=42,ret=False):
    F=folds(d,seed);pairs=[];fa=[]
    for i in range(10):
        f=fit([r for j,x in enumerate(F) if j!=i for r in x]);p=[(r['K'],f(r)) for r in F[i]];pairs+=p;fa.append(sum(a==b for a,b in p)/len(p))
    m=metr(pairs);m['fa']=fa;return m
def pc(m):return f"acc {100*m['acc']:.2f} mp {100*m['mp']:.2f} mr {100*m['mr']:.2f} recSed {100*m['sed']:.2f} wk1 {m['wk1']:.3f} wk2 {m['wk2']:.3f} two {m['two']}"
def full(name,fit):
    m=cv(tr,fit);f=fit(tr);t=metr([(r['K'],f(r)) for r in te])
    extra=''
    if hasattr(f,'t'):extra=f"nodes/leaves {c45.count(f.t)} root {f.t.get('attr')}"
    print(name,'CV',pc(m),'| test',round(100*t['acc'],1),sum(f(r)==r['K'] for r in te),extra)
    return m
print('== base');pf=full('pruned',c45p());ff=full('full',c45p(pr=False));print(pf['cm'],pf['R'])
print('== CF/m')
for cf in (.1,.25,.5):
    for m in (1,2,3): full(f'cf{cf} m{m}',c45p(m,cf))
print('== forced roots')
for a in A: full('root '+a,c45p(root=a))
# baselines
def maj(d):
    k=c45.majority(d);return lambda r:k
def nb(d):
    n=len(d);cnt=collections.Counter(r['K'] for r in d)
    def f(r):
        def s(k):
            v=math.log(cnt[k]/n)
            for a in A:v+=math.log((sum(x[a]==r[a] and x['K']==k for x in d)+1)/(cnt[k]+3))
            return v
        return max(K,key=s)
    return f
import numpy as np
from scipy.optimize import minimize
vals={a:sorted({r[a] for r in D}) for a in A}
def enc(r):return [1.0*(r[a]==v) for a in A for v in vals[a][1:]]
def olr(d,lam=1.0):
    X=np.array([enc(r) for r in d]);y=np.array([ORD[r['K']] for r in d]);p=X.shape[1]
    def nll(w):
        b=w[:p];t1=w[p];t2=t1+np.exp(w[p+1]);e=X@b
        s=lambda z:1/(1+np.exp(-z))
        P=np.stack([s(t1-e),s(t2-e)-s(t1-e),1-s(t2-e)],1)
        return -np.log(P[np.arange(len(y)),y]+1e-12).sum()+0.5*lam*b@b
    w=minimize(nll,np.zeros(p+2),method='BFGS').x
    def f(r):
        e=np.array(enc(r))@w[:p];t1=w[p];t2=t1+np.exp(w[p+1]);s=lambda z:1/(1+np.exp(-z))
        P=[s(t1-e),s(t2-e)-s(t1-e),1-s(t2-e)];return ['Rendah','Sedang','Tinggi'][int(np.argmax(P))]
    return f
print('== baselines');full('majority',lambda d:maj(d));full('nb',nb);full('olr',olr)
# paired corrected t
d=[a-b for a,b in zip(pf['fa'],ff['fa'])];md=st.mean(d);v=st.variance(d);t=md/math.sqrt((1/10+1/9)*v)
from scipy import stats
print('corrected t',md,t,2*stats.t.sf(abs(t),9))
R={'p':[], 'f':[]};w=l=0
for s in range(100):
    a=cv(tr,c45p(),s)['acc'];b=cv(tr,c45p(pr=False),s)['acc'];R['p'].append(a);R['f'].append(b);w+=a>b;l+=a<b
for k in R:print(k,100*st.mean(R[k]),100*st.stdev(R[k]))
print('w l tie',w,l,100-w-l)
def wil(k,n,z=1.96):
    p=k/n;c=(p+z*z/2/n)/(1+z*z/n);h=z*math.sqrt(p*(1-p)/n+z*z/4/n/n)/(1+z*z/n);return round(100*(c-h),1),round(100*(c+h),1)
for k,n in [(60,80),(24,28),(13,28),(23,24),(15,20),(14,20),(7,7),(3,7),(5,6),(16,20)]:print(k,n,wil(k,n))
# pakar 2
P2={8:'Sedang',14:'Sedang',17:'Sedang',53:'Sedang',95:'Sedang',81:'Sedang',99:'Tinggi'}
D2=[dict(r,K=P2.get(int(r['No']),r['K'])) for r in D]
f=c45p()(tr)
for nm,sl in (('all100',slice(0,100)),('train80',slice(0,80)),('test20',slice(80,100))):
    m=metr([(r['K'],f(r)) for r in D2[sl]]);print('P2 labels final model',nm,pc(m),sum(f(r)==r['K'] for r in D2[sl]),[round(x,3) for x in m['R']])
    m=metr([(r['K'],f(r)) for r in D[sl]]);print('score labels',nm,pc(m),sum(f(r)==r['K'] for r in D[sl]))
m=cv(D2,c45p());print('cv100 retrain P2',pc(m));m=cv(D,c45p());print('cv100 score',pc(m))
m=cv(D2[:80],c45p());print('cv80 retrain P2',pc(m));g=c45p()(D2[:80]);print('retrain P2 test',sum(g(r)==r['K'] for r in D2[80:]),c45.count(g.t),g.t['attr'])
k=metr([(a['K'],b['K']) for a,b in zip(D,D2)]);print('kappa classes P1vsP2',pc(k))
po=k['acc'];ca=collections.Counter(r['K'] for r in D);cb=collections.Counter(r['K'] for r in D2);pe=sum(ca[x]*cb[x] for x in K)/1e4;print('cohen',(po-pe)/(1-pe))
print('combos',len({tuple(r[a] for a in A) for r in tr}),len({tuple(r[a] for a in A) for r in te}))

import itertools
print('== kepekaan bobot skor')
base={'A1':[0,1,2],'A2':[0,2,4],'A3':[0,2,4],'A4':[1,2,1],'A5':[2,1,0]}
V={'A1':['Rendah','Sedang','Tinggi'],'A2':['Sempit','Sedang','Luas'],'A3':['Renggang','Sedang','Rapat'],'A4':['Vegetatif','Generatif Awal','Menjelang Panen'],'A5':['Sigatoka','Cordana','Pestalotiopsis']}
allc=[dict(zip(A,c)) for c in itertools.product(*[V[a] for a in A])]
def lab(r,w,t):
    s=sum(w[a][V[a].index(r[a])] for a in A);return 'Tinggi' if s>=t[0] else 'Sedang' if s>=t[1] else 'Rendah'
sc=[('S0 dasar',base,(9,5)),('S1 bobot setara 0-2 (A2,A3)',dict(base,A2=[0,1,2],A3=[0,1,2]),None),
('S2 A4 tanaman tua tertinggi',dict(base,A4=[0,1,2]),None),('S3 A5 0-4',dict(base,A5=[4,2,0]),None),('S4 A5 Sigatoka 4, lain 0',dict(base,A5=[4,0,0]),None),
('S5 ambang 10/6',base,(10,6)),('S6 ambang 8/4',base,(8,4))]
def qth(w):
    # ambang yang mempertahankan proporsi kelas awal pada 243 kombinasi
    s=sorted(sum(w[a][V[a].index(r[a])] for a in A) for r in allc)
    b=[lab(r,base,(9,5)) for r in allc];lo=b.count('Rendah');hi=b.count('Tinggi')
    return (s[-hi],s[lo])
for n,w,t in sc:
    t=t or qth(w)
    d=[dict(r,K=lab(r,w,t)) for r in D];f=c45p()(d[:80]);m=cv(d[:80],c45p())
    rl=c45.rules(f.t)
    base_f=c45p()(tr)
    agree=sum(f(r)==base_f(r) for r in allc)
    print(n,t,collections.Counter(r['K'] for r in d[:80]),'root',f.t.get('attr'),'2nd',{v:c.get('attr') for v,c in f.t.get('children',{}).items()},'rules',len(rl),'cv',round(100*m['acc'],2),'chg',sum(a['K']!=b['K'] for a,b in zip(d,D)),'agree243',agree)
f=c45p()(tr);print('final vs score on 243',sum(f(r)==lab(r,base,(9,5)) for r in allc))
