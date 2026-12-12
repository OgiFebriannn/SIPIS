"""C4.5 sesuai spesifikasi Proposal FIX:
- gain ratio, atribut terpilih harus gain >= rata-rata gain seluruh atribut kandidat
- pemisahan sah bila >= 2 cabang masing-masing berisi >= m=2 data
- berhenti bila murni / tidak ada pemisahan sah
- pessimistic error pruning CF 25% (z = 0,69), pers. (2.5) dan (2.6)
"""
import math
from collections import Counter

ATTRS = ['A1', 'A2', 'A3', 'A4', 'A5']
CLASSES = ['Tinggi', 'Sedang', 'Rendah']
M = 2
CF = 0.25
Z = 0.69


def entropy(rows):
    n = len(rows)
    if n == 0:
        return 0.0
    c = Counter(r['K'] for r in rows)
    return -sum((v / n) * math.log2(v / n) for v in c.values() if v)


def split_stats(rows, a):
    n = len(rows)
    groups = {}
    for r in rows:
        groups.setdefault(r[a], []).append(r)
    e = entropy(rows)
    rem = sum(len(g) / n * entropy(g) for g in groups.values())
    gain = e - rem
    si = -sum(len(g) / n * math.log2(len(g) / n) for g in groups.values())
    gr = gain / si if si > 0 else 0.0
    valid = sum(1 for g in groups.values() if len(g) >= M) >= 2
    return gain, si, gr, valid, groups


def majority(rows, default=None):
    if not rows:
        return default
    c = Counter(r['K'] for r in rows)
    best = max(c.values())
    for k in CLASSES:  # tie-break urutan kelas tetap
        if c.get(k, 0) == best:
            return k


def U(N, E):
    if N == 0:
        return 0.0
    if E == 0:
        return N * (1 - CF ** (1 / N))
    e5 = E + 0.5
    val = N * ((e5 + Z * Z / 2 + Z * math.sqrt(e5 * (1 - e5 / N) + Z * Z / 4)) / (N + Z * Z)) - E
    return val


def build(rows, attrs, default=None, log=None, path=()):
    node = {'n': len(rows), 'dist': Counter(r['K'] for r in rows), 'cls': majority(rows, default)}
    if len(rows) == 0 or len(node['dist']) <= 1 or not attrs:
        node['leaf'] = True
        return node
    stats = {a: split_stats(rows, a) for a in attrs}
    avg_gain = sum(s[0] for s in stats.values()) / len(stats)
    if log is not None:
        log.append((path, len(rows), entropy(rows), {a: s[:4] for a, s in stats.items()}, avg_gain))
    cands = [a for a in attrs if stats[a][3] and stats[a][0] > 0 and stats[a][0] >= avg_gain - 1e-12]
    if not cands:
        node['leaf'] = True
        return node
    best = max(cands, key=lambda a: (stats[a][2], -attrs.index(a)))
    node['leaf'] = False
    node['attr'] = best
    node['gr'] = stats[best][2]
    node['children'] = {}
    rest = [a for a in attrs if a != best]
    for v, g in sorted(stats[best][4].items()):
        node['children'][v] = build(g, rest, node['cls'], log, path + ((best, v),))
    return node


def leaf_err(node):
    return node['n'] - node['dist'].get(node['cls'], 0)


def est_leaf(node):
    E = leaf_err(node)
    return E + U(node['n'], E)


def prune(node, log=None, path=()):
    """Bottom-up PEP; mengembalikan estimasi galat subpohon setelah pruning."""
    if node['leaf']:
        return est_leaf(node)
    sub = sum(prune(ch, log, path + ((node['attr'], v),)) for v, ch in node['children'].items())
    as_leaf = est_leaf(node)
    if log is not None:
        log.append((path, node['attr'], node['n'], leaf_err(node), as_leaf, sub))
    if as_leaf <= sub + 1e-12:
        node['leaf'] = True
        node.pop('children')
        node['pruned_attr'] = node.pop('attr')
        return as_leaf
    return sub


def predict(node, r):
    while not node['leaf']:
        ch = node['children'].get(r[node['attr']])
        if ch is None:
            return node['cls']
        node = ch
    return node['cls']


def count(node):
    if node['leaf']:
        return 1, 1
    s = l = 0
    for ch in node['children'].values():
        a, b = count(ch)
        s += a
        l += b
    return s + 1, l


def rules(node, cond=()):
    if node['leaf']:
        return [(cond, node['cls'], node['n'], leaf_err(node))]
    out = []
    for v, ch in node['children'].items():
        out += rules(ch, cond + ((node['attr'], v),))
    return out


def depth(node):
    if node['leaf']:
        return 0
    return 1 + max(depth(c) for c in node['children'].values())
