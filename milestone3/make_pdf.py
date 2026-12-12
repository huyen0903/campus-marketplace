"""Small dependency-free text-to-PDF exporter for the Task A submission artifact."""
from pathlib import Path
import textwrap

root=Path(__file__).parent
lines=[]
for raw in (root/'TaskA.txt').read_text(encoding='utf-8').splitlines():
    lines.extend(textwrap.wrap(raw,width=94,replace_whitespace=False) or [''])
pages=[lines[i:i+54] for i in range(0,len(lines),54)]
objects=[]
objects.append(b'<< /Type /Catalog /Pages 2 0 R >>')
kids=' '.join(f'{3+i*2} 0 R' for i in range(len(pages)))
objects.append(f'<< /Type /Pages /Kids [{kids}] /Count {len(pages)} >>'.encode())
for i,page in enumerate(pages):
    content=['BT','/F1 10 Tf','48 744 Td','13 TL']
    for line in page:
        safe=line.replace('\\','\\\\').replace('(','\\(').replace(')','\\)').encode('latin-1','replace').decode('latin-1')
        content.append(f'({safe}) Tj T*')
    content.append('ET'); data='\n'.join(content).encode('latin-1')
    content_id=4+i*2
    objects.append(f'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 {3+len(pages)*2} 0 R >> >> /Contents {content_id} 0 R >>'.encode())
    objects.append(b'<< /Length '+str(len(data)).encode()+b' >>\nstream\n'+data+b'\nendstream')
objects.append(b'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>')
pdf=bytearray(b'%PDF-1.4\n'); offsets=[0]
for n,obj in enumerate(objects,1):
    offsets.append(len(pdf));pdf.extend(f'{n} 0 obj\n'.encode()+obj+b'\nendobj\n')
xref=len(pdf);pdf.extend(f'xref\n0 {len(objects)+1}\n0000000000 65535 f \n'.encode())
for off in offsets[1:]:pdf.extend(f'{off:010d} 00000 n \n'.encode())
pdf.extend(f'trailer\n<< /Size {len(objects)+1} /Root 1 0 R >>\nstartxref\n{xref}\n%%EOF\n'.encode())
(root/'TaskA.pdf').write_bytes(pdf)
print(f'Wrote TaskA.pdf with {len(pages)} pages')
