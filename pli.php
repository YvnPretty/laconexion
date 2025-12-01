<?php
declare(strict_types=1);
session_start();

function elemento(int $y): string {
    $m = $y % 5;
    if ($m < 0) $m += 5;
    return ['Metal','Agua','Madera','Fuego','Tierra'][$m];
}

$colores = [
    'Metal'  => ['bg'=>'linear-gradient(135deg,#e6eef9,#c7d2e8)','text'=>'#0b2340'],
    'Agua'   => ['bg'=>'linear-gradient(135deg,#e6f7ff,#bfe9ff)','text'=>'#02324a'],
    'Madera' => ['bg'=>'linear-gradient(135deg,#e8fbf0,#c7f0d1)','text'=>'#063826'],
    'Fuego'  => ['bg'=>'linear-gradient(135deg,#fff1ea,#ffd6c2)','text'=>'#4a1400'],
    'Tierra' => ['bg'=>'linear-gradient(135deg,#fff6ec,#f2dec0)','text'=>'#4a2e07'],
];

$result = null;
$old = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_token'];

$isAjax = (
    isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
) || (strpos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted = filter_input(INPUT_POST, 'csrf', FILTER_UNSAFE_RAW) ?? '';
    $raw = trim((string) (filter_input(INPUT_POST, 'anio', FILTER_UNSAFE_RAW) ?? ''));
    $old = $raw;

    if (!hash_equals($csrf, $posted)) {
        $result = ['error' => 'Petición inválida'];
    } elseif ($raw === '') {
        $result = ['error' => 'Ingresa un año'];
    } elseif (!preg_match('/^-?\d+$/', $raw)) {
        $result = ['error' => 'Formato inválido. Usa solo enteros (ej. 1990)'];
    } else {
        $y = intval($raw, 10);
        $e = elemento($y);
        $m = $y % 5; if ($m < 0) $m += 5;
        $cfg = $colores[$e] ?? ['bg'=>'#ffffff','text'=>'#000000'];
        $result = [
            'anio' => $y,
            'mod' => $m,
            'elemento' => $e,
            'bg' => $cfg['bg'],
            'text' => $cfg['text']
        ];
    }

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$activeColor = '#ffffff10';
$activeText = '#fff';
if ($result && empty($result['error'])) {
    $activeColor = $result['bg'] ?? $activeColor;
    $activeText = $result['text'] ?? $activeText;
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Elemento</title>
<style>
:root{
  --card-radius:14px;
  --gap:12px;
  --accent:#0b3d91;
  --surface: rgba(255,255,255,0.06);
  --glass: rgba(255,255,255,0.08);
}
*{box-sizing:border-box}
html,body{height:100%}
body{
  margin:0;
  font-family:Inter,system-ui,Arial,sans-serif;
  display:flex;
  align-items:center;
  justify-content:center;
  padding:20px;
  background:radial-gradient(circle at 10% 10%, #071428 0%, #02101a 40%, #001217 100%);
  color:#fff;
}

.wrapper{
  width:100%;
  max-width:820px;
  display:grid;
  grid-template-columns: 1fr 340px;
  gap:24px;
  align-items:start;
}
@media (max-width:880px){
  .wrapper{grid-template-columns:1fr}
}

.card{
  border-radius:var(--card-radius);
  padding:20px;
  background:var(--surface);
  box-shadow:0 10px 30px rgba(2,6,23,0.6);
  backdrop-filter: blur(6px);
}

.panel{
  border-radius:var(--card-radius);
  padding:18px;
  transition: background .6s ease, color .5s ease, transform .18s ease;
}

.header{display:flex;align-items:center;justify-content:space-between;gap:12px}
.h-title{font-size:18px;font-weight:700;margin:0}

.form-row{display:flex;gap:10px;align-items:center;margin-top:var(--gap)}

input[type="text"]{
  width:100%;
  padding:12px 14px;
  border-radius:10px;
  border:none;
  background:var(--glass);
  color:inherit;
  font-size:15px;
  box-shadow: inset 0 -2px 8px rgba(0,0,0,0.25);
}

.button{
  padding:12px 14px;
  border-radius:10px;
  border:none;
  background:var(--accent);
  color:#fff;
  font-weight:700;
  cursor:pointer;
}

.result{
  margin-top:16px;
  padding:14px;
  border-radius:10px;
  background:rgba(0,0,0,0.06);
  color:inherit;
  font-weight:700;
  text-align:center;
}

.error{
  margin-top:12px;
  padding:12px;
  border-radius:10px;
  background:linear-gradient(90deg,#ff6b6b,#ff8d7a);
  color:#2b0000;
  font-weight:700;
  text-align:center;
}

.table{
  margin-top:14px;
  width:100%;
  border-collapse:collapse;
  font-size:13px;
}
.table th,.table td{padding:8px 6px;text-align:center;background:rgba(255,255,255,0.35);border-radius:6px}

.info-right{display:flex;flex-direction:column;gap:12px}
.table-wrap{display:grid;gap:8px}

</style>
</head>
<body>
<main class="wrapper">

  <section id="mainPanel" class="card panel" style="background:<?= htmlspecialchars($activeColor, ENT_QUOTES) ?>;color:<?= htmlspecialchars($activeText, ENT_QUOTES) ?>">
    <div class="header">
      <div>
        <h1 class="h-title">Elemento del Año</h1>
      </div>
      <div class="small">Test A: 1990 → Metal</div>
    </div>

    <form id="form" method="post" novalidate>
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES) ?>">
      <div class="form-row">
        <label for="anio" style="min-width:68px">Año</label>
        <div style="width:100%;display:flex;gap:8px">
          <input id="anio" name="anio" type="text" inputmode="numeric" placeholder="ej. 1990" value="<?= htmlspecialchars($old, ENT_QUOTES) ?>">
          <button id="submitBtn" class="button" type="submit">Calcular</button>
        </div>
      </div>
    </form>

    <div id="feedback">
      <?php if ($result && isset($result['error'])): ?>
        <div class="error"><?= htmlspecialchars($result['error'], ENT_QUOTES) ?></div>
      <?php elseif ($result): ?>
        <div class="result"><?= htmlspecialchars((string)$result['anio'], ENT_QUOTES) ?> → módulo <?= htmlspecialchars((string)$result['mod'], ENT_QUOTES) ?> → <strong><?= htmlspecialchars($result['elemento'], ENT_QUOTES) ?></strong></div>
      <?php endif; ?>
    </div>
  </section>

  <aside class="card panel info-right" id="sidePanel">
    <div>
      <h2 class="h-title" style="font-size:16px;color:#fff">Tabla rápida</h2>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr><th>%5</th><th>Elemento</th></tr>
          </thead>
          <tbody>
            <tr><td>0</td><td>Metal</td></tr>
            <tr><td>1</td><td>Agua</td></tr>
            <tr><td>2</td><td>Madera</td></tr>
            <tr><td>3</td><td>Fuego</td></tr>
            <tr><td>4</td><td>Tierra</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </aside>

</main>

<script>
(function(){
  var form = document.getElementById('form');
  var anio = document.getElementById('anio');
  var feedback = document.getElementById('feedback');
  var mainPanel = document.getElementById('mainPanel');
  var sidePanel = document.getElementById('sidePanel');
  var submitBtn = document.getElementById('submitBtn');

  function showError(msg){
    feedback.innerHTML = '<div class="error">'+msg+'</div>';
  }

  function showResult(obj){
    if (obj.error) return showError(obj.error);

    feedback.innerHTML =
      '<div class="result">'+obj.anio+' → módulo '+obj.mod+' → <strong>'+obj.elemento+'</strong></div>';

    mainPanel.style.transition = 'background .6s ease, color .5s ease';
    mainPanel.style.background = obj.bg;
    mainPanel.style.color = obj.text;
    sidePanel.style.transform = 'translateY(-6px)';
    setTimeout(()=>{ sidePanel.style.transform=''; },450);
  }

  form.addEventListener('submit', function(e){
    e.preventDefault();
    var v = anio.value.trim();
    if (!/^-?\d+$/.test(v)) {
      showError('Formato inválido. Usa solo enteros.');
      return;
    }

    submitBtn.disabled = true;
    submitBtn.textContent = '...';

    var xhr = new XMLHttpRequest();
    xhr.open('POST', window.location.href, true);
    xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');
    xhr.onreadystatechange = function(){
      if (xhr.readyState !== 4) return;
      submitBtn.disabled = false;
      submitBtn.textContent = 'Calcular';
      if (xhr.status >= 200 && xhr.status < 300) {
        try { showResult(JSON.parse(xhr.responseText)); }
        catch(e){ showError('Error en servidor'); }
      } else {
        showError('Error '+xhr.status);
      }
    };
    xhr.send(new FormData(form));
  });
})();
</script>
</body>
</html>
