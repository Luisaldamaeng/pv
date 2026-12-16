<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
  <link rel="icon" href="../assets/img/favicon.ico" type="image/x-icon">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Imprimir Factura</title>
<script src="../assets/js/number_to_words.js"></script>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Courier New',monospace;background:#fff;padding:20px;font-size:12px;color:#000}
.factura{max-width:300px;margin:0 auto;border:1px dashed #000;padding:10px}
.header{text-align:center;margin-bottom:10px}
.header h2{font-size:14px;margin-bottom:4px}
.header p{font-size:10px;line-height:1.4}
.info-row{display:flex;justify-content:space-between;margin:4px 0;font-size:11px}
.info-row span{font-weight:bold}
.tabla{width:100%;border-collapse:collapse;margin:10px 0;font-size:10px}
.tabla th,.tabla td{padding:3px 2px;border:1px solid #000;text-align:center}
.tabla th{background:#f0f0f0;font-weight:bold}
.total-line{border-top:2px solid #000;margin-top:8px;padding-top:6px;font-size:12px;font-weight:bold;text-align:right}
.footer{text-align:center;margin-top:10px;font-size:9px;line-height:1.4}
.hidden{display:none}
@media print{
body{padding:0}
.factura{border:none;max-width:100%}
.no-print{display:none}
}
</style>
</head>
<body>
<div class="no-print" style="text-align:center;margin-bottom:20px">
<button onclick="window.print()" style="padding:10px 20px;font-size:14px;cursor:pointer">IMPRIMIR</button>
<button onclick="window.close()" style="padding:10px 20px;font-size:14px;cursor:pointer;margin-left:10px">CERRAR</button>
</div>
<div class="factura" id="factura_print">
<div class="header">
<h2 id="_empresa">FACTURA</h2>
<p id="_direccion"></p>
<p id="_ruc"></p>
</div>
<div class="info-row">
<span>Factura Nro:</span> <span id="num_factura"></span>
</div>
<div class="info-row">
<span>Timbrado:</span> <span id="timbrado"></span>
</div>
<div class="info-row">
<span>Fecha:</span> <span id="fecha"></span>
</div>
<div class="info-row">
<span>Cliente:</span> <span id="cliente_nombre"></span>
</div>
<div class="info-row">
<span>RUC/Cedula:</span> <span id="cliente_ruc"></span>
</div>
<table class="tabla">
<thead>
<tr><th>Cant</th><th>Descripcion</th><th>Precio</th><th>Total</th></tr>
</thead>
<tbody id="items_body"></tbody>
</table>
<div class="total-line">
TOTAL: <span id="total_factura">0</span>
</div>
<div id="total_letras" style="font-size:10px;margin-top:6px;border-top:1px dashed #000;padding-top:4px;"></div>
<div class="footer">
<p>Gracias por su compra</p>
<p>Sistema de Facturacion</p>
</div>
</div>
<script>
function formatNumber(num){return Number(num).toLocaleString('es-PY');}
function formatTotal(num){return Math.round(Number(num)||0).toLocaleString('es-PY',{maximumFractionDigits:0});}
(function(){
const params=new URLSearchParams(window.location.search);
const movifact=params.get('movifact');
if(!movifact){
document.getElementById('factura_print').innerHTML='<p style="text-align:center;color:red">No se especifico numero de factura</p>';
return;
}
fetch('../backend/obtener_factura.php?movifact='+movifact)
.then(r=>r.json())
.then(data=>{
if(!data.success){
document.getElementById('factura_print').innerHTML='<p style="text-align:center;color:red">'+data.message+'</p>';
return;
}
const f=data.factura;
const d=data.detalle;
document.getElementById('num_factura').textContent=f.BOLETA;
document.getElementById('timbrado').textContent=f.TIMBRADO||'N/A';
document.getElementById('fecha').textContent=f.FECHA;
document.getElementById('cliente_nombre').textContent=f.CLIENTE_NOMBRE||'Cliente #'+f.CLIENTE;
document.getElementById('cliente_ruc').textContent=f.RUC||'';
let totalGen=0;
const tbody=document.getElementById('items_body');
tbody.innerHTML='';
d.forEach(function(item){
const subtotal=Math.round(parseFloat(item.total)||0);
const cant=parseFloat(item.cantidad)||0;
const cantShow=cant%1===0?Math.floor(cant):cant;
const precio=parseFloat(item.precio)||0;
totalGen+=subtotal;
const tr=document.createElement('tr');
tr.innerHTML='<td>'+cantShow+'</td><td style="text-align:left">'+item.nombre+'</td><td>'+formatNumber(precio)+'</td><td>'+formatTotal(subtotal)+'</td>';
tbody.appendChild(tr);
});
document.getElementById('total_factura').textContent=formatTotal(totalGen);
document.getElementById('total_letras').textContent='Son: '+numberToWords(totalGen);
})
.catch(function(err){
document.getElementById('factura_print').innerHTML='<p style="text-align:center;color:red">Error: '+err.message+'</p>';
});
})();
</script>
</body>
</html>