<?php
require __DIR__ . '/db.php';
require __DIR__ . '/mail.php';

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$pdo = conectar();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $inst = trim($_POST['institucion'] ?? '');
    $msg = '';

    if ($accion === 'crear' && $nombre && $correo && $inst) {
        $st = $pdo->prepare('INSERT INTO participantes (nombre, correo, institucion) VALUES (?, ?, ?)');
        $st->execute([$nombre, $correo, $inst]);
        $html = '<h3>Nuevo participante registrado</h3><p><b>Nombre:</b> ' . h($nombre) .
                '</p><p><b>Correo:</b> ' . h($correo) . '</p><p><b>Institución:</b> ' . h($inst) . '</p>';
        $ok = enviar_correo($html, 'Nuevo registro: ' . $nombre);
        $msg = $ok ? 'Registro guardado y correo enviado' : 'Registro guardado (no se pudo enviar el correo)';
    } elseif ($accion === 'actualizar' && $id && $nombre && $correo && $inst) {
        $st = $pdo->prepare('UPDATE participantes SET nombre = ?, correo = ?, institucion = ? WHERE id = ?');
        $st->execute([$nombre, $correo, $inst, $id]);
        $msg = 'Registro actualizado';
    } elseif ($accion === 'eliminar' && $id) {
        $st = $pdo->prepare('DELETE FROM participantes WHERE id = ?');
        $st->execute([$id]);
        $msg = 'Registro eliminado';
    }
    header('Location: /?m=' . urlencode($msg));
    exit;
}

$editar = null;
if (isset($_GET['editar'])) {
    $st = $pdo->prepare('SELECT * FROM participantes WHERE id = ?');
    $st->execute([(int)$_GET['editar']]);
    $editar = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}
$filas = $pdo->query('SELECT * FROM participantes ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registro de Participantes | Landing Page</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <style>
    body { background-color: #f4f6f8; }
    main { margin-top: -40px; }
    .hero { background: linear-gradient(135deg, #1e88e5 0%, #1565c0 100%); color: white; padding: 80px 0 100px 0; text-align: center; }
    .hero h1 { margin-top: 0; font-size: 3rem; font-weight: 300; }
    .card-panel { border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
    td a, td button { cursor: pointer; color: #212121; }
  </style>
</head>
<body>
  <header class="hero">
    <div class="container">
      <h1>Regístrate al Evento</h1>
      <p class="flow-text">Asegura tu lugar registrando tus datos a continuación.</p>
    </div>
  </header>
  <main>
    <div class="container">
      <?php if (!empty($_GET['m'])): ?>
        <div class="card-panel green lighten-4"><?= h($_GET['m']) ?></div>
      <?php endif; ?>
      <div class="row">
        <div class="col s12 m5">
          <div class="card-panel">
            <h5 class="center-align"><?= $editar ? 'Editar Registro' : 'Nuevo Registro' ?></h5>
            <form method="post" action="/">
              <input type="hidden" name="accion" value="<?= $editar ? 'actualizar' : 'crear' ?>">
              <input type="hidden" name="id" value="<?= $editar ? (int)$editar['id'] : 0 ?>">
              <div class="input-field">
                <i class="material-icons prefix">person</i>
                <input id="nombre" name="nombre" type="text" required value="<?= h($editar['nombre'] ?? '') ?>">
                <label for="nombre" class="active">Nombre Completo</label>
              </div>
              <div class="input-field">
                <i class="material-icons prefix">email</i>
                <input id="correo" name="correo" type="email" required value="<?= h($editar['correo'] ?? '') ?>">
                <label for="correo" class="active">Correo Electrónico</label>
              </div>
              <div class="input-field">
                <i class="material-icons prefix">business</i>
                <input id="institucion" name="institucion" type="text" required value="<?= h($editar['institucion'] ?? '') ?>">
                <label for="institucion" class="active">Institución o Empresa</label>
              </div>
              <div class="center-align">
                <button class="btn blue darken-2" type="submit"><?= $editar ? 'Actualizar' : 'Guardar' ?></button>
                <?php if ($editar): ?><a class="btn grey" href="/">Cancelar</a><?php endif; ?>
              </div>
            </form>
          </div>
        </div>
        <div class="col s12 m7">
          <div class="card-panel">
            <h5 class="center-align">Participantes Registrados</h5>
            <table class="highlight responsive-table">
              <thead><tr><th>Nombre</th><th>Correo</th><th>Institución</th><th class="center-align">Acciones</th></tr></thead>
              <tbody>
              <?php if (!$filas): ?>
                <tr><td colspan="4" class="center-align grey-text">No hay participantes registrados aún.</td></tr>
              <?php endif; ?>
              <?php foreach ($filas as $f): ?>
                <tr>
                  <td><?= h($f['nombre']) ?></td>
                  <td><?= h($f['correo']) ?></td>
                  <td><?= h($f['institucion']) ?></td>
                  <td class="center-align">
                    <a href="/?editar=<?= (int)$f['id'] ?>" title="Editar"><i class="material-icons">edit</i></a>
                    <form method="post" action="/" style="display:inline" onsubmit="return confirm('¿Eliminar este registro?')">
                      <input type="hidden" name="accion" value="eliminar">
                      <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                      <button type="submit" class="btn-flat" style="padding:0" title="Eliminar"><i class="material-icons">delete</i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>
</body>
</html>
