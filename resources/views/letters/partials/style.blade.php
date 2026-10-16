<style>
    @page { size: A4; margin: 18mm 20mm; }
    body { font-family: DejaVu Serif, serif; font-size: 11pt; color: #111; background: white; line-height: 1.2; }
    .letterhead { text-align: center; border-bottom: 3px double #111; padding-bottom: 8px; margin-bottom: 18px; }
    .letterhead table { width: 100%; border-collapse: collapse; }
    .letterhead .logo { width: 22mm; }
    .letterhead .logo img { width: 19mm; max-height: 23mm; }
    .letterhead h1 { text-align: center; margin: 0; font-size: 17px; }
    .letterhead h2 { text-align: center; margin: 0; font-size: 14px; }
    .letterhead p { margin: 2px 0 0; font-size: 9px; }
    .uploaded-letterhead { text-align: center; margin-bottom: 18px; }
    .uploaded-letterhead img { max-width: 170mm; }
    .title { text-align: center; margin: 18px 0; }
    .title h2 { margin: 0; font-size: 14px; text-decoration: underline; }
    .title p { text-align: center; margin: 2px 0; }
    .details { width: 100%; border-collapse: collapse; margin: 4px 0 8px; }
    .details td { padding: 1.5px 0; vertical-align: top; }
    .details .label { width: 39%; }
    .details .colon { width: 3%; }
    p { text-align: justify; }
    .section { font-weight: bold; margin-top: 12px; }
    .signature-wrap { margin-top: 12px; page-break-inside: avoid; }
    .signature { width: 70mm; display: inline-block; text-align: center; }
    .signature p { text-align: center; margin: 2px 0; }
    .signature-space { height: 25mm; }
    @if(isset($presentation['header_template']))
        @page { margin: {{ $presentation['header_template']['margin_top'] }}mm {{ $presentation['header_template']['margin_right'] }}mm {{ $presentation['header_template']['margin_bottom'] }}mm {{ $presentation['header_template']['margin_left'] }}mm; }
        body { font-family: {{ $presentation['header_template']['font_family'] === 'sans' ? 'DejaVu Sans, sans-serif' : 'DejaVu Serif, serif' }}; font-size: {{ $presentation['header_template']['body_size'] }}pt; }
    @endif
    .notice { margin-top: 12px; padding-top: 8px; border-top: 1px solid #ccc; font-size: 8px; color: #555; }
</style>
