{{-- Estilos comunes de los reportes en PDF (dompdf: tablas y DejaVu Sans para las tildes). --}}
<style>
    @page { margin: 16mm 14mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1f2933; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; padding: 0; }
    .nombre { font-size: 13pt; font-weight: bold; }
    .muted { color: #5f6b76; }
    .small { font-size: 7.5pt; }
    .titulo { font-size: 12pt; font-weight: bold; letter-spacing: 1px; text-align: right; }
    .subtitulo { text-align: right; }
    .seccion { margin-top: 14px; }
    .seccion-titulo { font-size: 10pt; font-weight: bold; margin: 14px 0 4px; }
    .resumen td { border: 1px solid #c7ced6; padding: 6px 8px; width: 25%; }
    .resumen .etiqueta { color: #5f6b76; font-size: 8pt; }
    .resumen .valor { font-size: 12pt; font-weight: bold; }
    .resumen .nota { font-size: 7.5pt; color: #5f6b76; }
    .detalle th { background: #eef1f4; text-align: left; padding: 4px 5px; border-bottom: 1px solid #c7ced6; font-size: 8pt; }
    .detalle td { padding: 4px 5px; border-bottom: 1px solid #e3e7eb; }
    .detalle .num { text-align: right; white-space: nowrap; }
    .detalle tr.total td { font-weight: bold; border-top: 1px solid #1f2933; border-bottom: none; }
    .detalle tr.anulado td { color: #8a949e; }
    .detalle tr.cero td { color: #8a949e; }
    .tachado { text-decoration: line-through; }
    .aviso { border: 1px dashed #b54708; color: #b54708; padding: 5px 8px; }
    .firma { margin-top: 48px; }
    .firma td { width: 50%; text-align: center; }
    .linea { border-top: 1px solid #1f2933; margin: 0 28px; padding-top: 3px; }
    .pie { margin-top: 18px; border-top: 1px solid #c7ced6; padding-top: 4px; }
</style>
