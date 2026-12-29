#!/usr/bin/env python3
"""Create or apply a local copy plan; never delete or overwrite a different file."""
import argparse, hashlib, json, shutil
from pathlib import Path

def sha256(p):
    with p.open('rb') as f:
        return hashlib.file_digest(f, 'sha256').hexdigest()

def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('source', type=Path)
    parser.add_argument('target', type=Path)
    parser.add_argument('--apply', action='store_true')
    args=parser.parse_args()
    source=args.source.resolve(strict=True);target=args.target.resolve(strict=True)
    if not source.is_dir() or not target.is_dir() or source==target or source.is_relative_to(target) or target.is_relative_to(source):
        parser.error('Specify two independent existing local directories.')
    rows=[]
    for p in sorted(source.rglob('*')):
        if p.is_symlink() or p.is_junction() or not p.is_file(): continue
        relative=p.relative_to(source);d=target/relative
        if not p.resolve(strict=True).is_relative_to(source) or not d.resolve().is_relative_to(target) or d.is_symlink() or d.is_junction():
            raise SystemExit('Unsafe path rejected')
        digest=sha256(p)
        action='copy' if not d.exists() else ('reuse' if d.is_file() and sha256(d)==digest else 'conflict')
        rows.append({'relative':relative.as_posix(),'sha256':digest,'action':action})
    if args.apply:
        if any(x['action']=='conflict' for x in rows): raise SystemExit('Conflicts must be resolved before copying')
        for row in rows:
            if row['action']=='copy':
                p=source/row['relative'];d=target/row['relative'];d.parent.mkdir(parents=True,exist_ok=True)
                with p.open('rb') as a,d.open('xb') as b: shutil.copyfileobj(a,b)
                if sha256(d)!=row['sha256']: raise SystemExit('Copy digest mismatch')
    print(json.dumps({'applied':args.apply,'files':rows},ensure_ascii=False,indent=2))

if __name__=='__main__': main()
