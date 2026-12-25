#!/usr/bin/env python3
"""
Development tool - NOT part of the plugin at runtime (never loaded by WordPress).

Builds the translation files of TopJump:
  1. scans the PHP sources for __(), _e(), esc_html__(), esc_attr__(), esc_html_e(), esc_attr_e() calls
     with the 'topjump' text domain,
  2. reads the translations from tools/translations.txt,
  3. writes languages/topjump.pot and languages/topjump-<locale>.po,
  4. compiles languages/topjump-<locale>.mo (own msgfmt implementation, no gettext needed).

Usage:  python tools/build-i18n.py
Strings in code stay English; a string missing from translations.txt is reported and left untranslated.
"""
import glob
import os
import re
import struct
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
LOCALES = ['pl_PL', 'de_DE', 'cs_CZ', 'sk_SK', 'fr_FR', 'es_ES', 'it_IT', 'pt_PT', 'hu_HU']
PLURALS = {
    'pl_PL': 'nplurals=3; plural=(n==1 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);',
    'cs_CZ': 'nplurals=3; plural=(n==1) ? 0 : (n>=2 && n<=4) ? 1 : 2;',
    'sk_SK': 'nplurals=3; plural=(n==1) ? 0 : (n>=2 && n<=4) ? 1 : 2;',
    'fr_FR': 'nplurals=2; plural=(n > 1);',
}
CALL = re.compile(r"""(?:esc_html__|esc_attr__|esc_html_e|esc_attr_e|__|_e)\(\s*'((?:[^'\\]|\\.)*)'\s*,\s*'topjump'""")


def extract():
    found = {}
    for path in sorted(glob.glob(os.path.join(ROOT, '**', '*.php'), recursive=True)):
        rel = os.path.relpath(path, ROOT).replace('\\', '/')
        with open(path, encoding='utf-8') as fh:
            for no, line in enumerate(fh, 1):
                for m in CALL.finditer(line):
                    found.setdefault(m.group(1).replace("\\'", "'"), []).append('%s:%d' % (rel, no))
    return found


def load_translations():
    data = {}
    with open(os.path.join(ROOT, 'tools', 'translations.txt'), encoding='utf-8') as fh:
        for no, line in enumerate(fh, 1):
            line = line.rstrip('\n')
            if not line or line.startswith('#'):
                continue
            cols = line.split(' || ')
            if len(cols) != 10:
                sys.exit('translations.txt line %d: expected 10 columns, got %d' % (no, len(cols)))
            data[cols[0]] = dict(zip(LOCALES, cols[1:]))
    return data


def esc(s):
    return s.replace('\\', '\\\\').replace('"', '\\"').replace('\n', '\\n')


def header(locale):
    lines = [
        'Project-Id-Version: TopJump 1.0.0',
        'Report-Msgid-Bugs-To: ',
        'POT-Creation-Date: ',
        'PO-Revision-Date: ',
        'Last-Translator: ',
        'Language-Team: ',
        'Language: %s' % locale,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'Plural-Forms: %s' % PLURALS.get(locale, 'nplurals=2; plural=(n != 1);'),
    ]
    return ''.join(l + '\n' for l in lines)


def write_po(path, locale, ids, refs, tr):
    out = ['msgid ""', 'msgstr ""']
    out += ['"%s"' % esc(l + '\n') for l in header(locale).split('\n')[:-1]]
    out.append('')
    for mid in ids:
        out.append('#: ' + ' '.join(refs[mid][:3]))
        if re.search(r'%(\d\$)?s', mid):
            out.append('#, php-format')
        out.append('msgid "%s"' % esc(mid))
        out.append('msgstr "%s"' % esc(tr(mid)))
        out.append('')
    with open(path, 'w', encoding='utf-8', newline='\n') as fh:
        fh.write('\n'.join(out))


def write_mo(path, locale, pairs):
    entries = {'': header(locale)}
    entries.update({k: v for k, v in pairs.items() if v})
    keys = sorted(entries)
    ids = b''
    strs = b''
    offsets = []
    for k in keys:
        kb, vb = k.encode('utf-8'), entries[k].encode('utf-8')
        offsets.append((len(ids), len(kb), len(strs), len(vb)))
        ids += kb + b'\0'
        strs += vb + b'\0'
    n = len(keys)
    keystart = 7 * 4 + 16 * n
    valstart = keystart + len(ids)
    table_k, table_v = b'', b''
    for o1, l1, o2, l2 in offsets:
        table_k += struct.pack('<II', l1, o1 + keystart)
        table_v += struct.pack('<II', l2, o2 + valstart)
    # No hash table (size 0); its offset points right after the tables, as WordPress' reader expects.
    data = struct.pack('<IIIIIII', 0x950412DE, 0, n, 7 * 4, 7 * 4 + 8 * n, 0, 7 * 4 + 16 * n)
    with open(path, 'wb') as fh:
        fh.write(data + table_k + table_v + ids + strs)


def main():
    refs = extract()
    ids = list(refs)
    trans = load_translations()
    missing = [i for i in ids if i not in trans]
    unused = [t for t in trans if t not in refs]
    for m in missing:
        print('MISSING translation:', m)
    for u in unused:
        print('UNUSED translation (string no longer in code):', u)

    lang_dir = os.path.join(ROOT, 'languages')
    os.makedirs(lang_dir, exist_ok=True)
    write_po(os.path.join(lang_dir, 'topjump.pot'), '', ids, refs, lambda m: '')

    for locale in LOCALES + ['en_US']:
        if locale == 'en_US':
            tr = lambda m: m
        else:
            tr = lambda m, l=locale: trans.get(m, {}).get(l, '')
        write_po(os.path.join(lang_dir, 'topjump-%s.po' % locale), locale, ids, refs, tr)
        write_mo(os.path.join(lang_dir, 'topjump-%s.mo' % locale), locale, {m: tr(m) for m in ids})

    print('%d strings, %d locales written to %s' % (len(ids), len(LOCALES) + 1, lang_dir))
    return 1 if missing else 0


if __name__ == '__main__':
    sys.exit(main())
