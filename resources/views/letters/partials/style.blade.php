<style>
    @page { size: A4; margin: 18mm 20mm; }
    body { font-family: 'Times New Roman', 'Times-Roman', Times, 'DejaVu Serif', serif; font-size: 11.5pt; color: #111; background: white; line-height: 1.25; }
    .letterhead { text-align: center; border-bottom: 3px double #111; padding-bottom: 8px; margin-bottom: 18px; }
    .letterhead table { width: 100%; border-collapse: collapse; }
    .letterhead .logo { width: 22mm; }
    .letterhead .logo img { width: 19mm; max-height: 23mm; }
    .letterhead h1 { text-align: center; margin: 0; font-size: 17px; }
    .letterhead h2 { text-align: center; margin: 0; font-size: 14px; }
    .letterhead p { margin: 2px 0 0; font-size: 9.5px; }
    .uploaded-letterhead { text-align: center; margin-bottom: 18px; }
    .uploaded-letterhead img { max-width: 170mm; }
    .title { text-align: center; margin: 16px 0; }
    .title h2 { margin: 0; font-size: 14pt; text-decoration: underline; font-weight: bold; letter-spacing: 0.5px; }
    .title p { text-align: center; margin: 3px 0 0; font-size: 11pt; }
    .details { width: 100%; border-collapse: collapse; margin: 6px 0 10px; }
    .details td { padding: 2px 0; vertical-align: top; font-size: 11.5pt; }
    .details .label { width: 38%; }
    .details .colon { width: 3%; }
    p { text-align: justify; line-height: 1.25; margin: 6px 0; font-size: 11.5pt; }
    .section { font-weight: bold; margin-top: 10px; margin-bottom: 4px; font-size: 11.5pt; }
    .signature-wrap { margin-top: 14px; page-break-inside: avoid; }
    .signature { width: 75mm; display: inline-block; text-align: center; }
    .signature p { text-align: center; margin: 2px 0; font-size: 11.5pt; }
    .signature-space { height: 25mm; }
    .signature-dual { width: 100%; border-collapse: collapse; margin-top: 15px; page-break-inside: avoid; }
    .signature-dual td { width: 50%; vertical-align: top; text-align: center; padding: 0 4mm; }
    .signature-dual p { text-align: center; margin: 2px 0; font-size: 11.5pt; }
    @if(isset($presentation['header_template']))
        @page { margin: {{ $presentation['header_template']['margin_top'] }}mm {{ $presentation['header_template']['margin_right'] }}mm {{ $presentation['header_template']['margin_bottom'] }}mm {{ $presentation['header_template']['margin_left'] }}mm; }
        body { font-family: {{ $presentation['header_template']['font_family'] === 'sans' ? 'DejaVu Sans, Arial, sans-serif' : "'Times New Roman', 'Times-Roman', Times, 'DejaVu Serif', serif" }}; font-size: {{ $presentation['header_template']['body_size'] }}pt; }
    @endif
    .notice { margin-top: 12px; padding-top: 8px; border-top: 1px solid #ccc; font-size: 8px; color: #555; }
</style>
