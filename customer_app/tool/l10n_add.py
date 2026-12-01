# Adds/updates ARB keys from a TSV (key<TAB>en<TAB>ar). Usage: python3 tool/l10n_add.py keys.tsv lib/core/i18n/arb/app_en.arb lib/core/i18n/arb/app_ar.arb
import json, sys, re, collections
tsv, en_p, ar_p = sys.argv[1:4]
def load(p): return json.load(open(p), object_pairs_hook=collections.OrderedDict)
en, ar = load(en_p), load(ar_p)
for line in open(tsv, encoding='utf-8'):
    line=line.rstrip('\n')
    if not line.strip(): continue
    k, e, a = line.split('\t')[:3]
    en[k]=e; ar[k]=a
    ph=['count'] if e.startswith('{count, plural') else re.findall(r'\{(\w+)\}', e)
    if ph:
        en['@'+k]={'placeholders':{p:{'type':'int' if p in ('count','pct','index','n','rank','months','years','total','qty') else 'String'} for p in ph}}
json.dump(en, open(en_p,'w'), ensure_ascii=False, indent=2); open(en_p,'a').write('\n')
json.dump(ar, open(ar_p,'w'), ensure_ascii=False, indent=2); open(ar_p,'a').write('\n')
