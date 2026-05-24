<?php
session_start();

// --- 1. CONEXIUNE BAZA DE DATE ---
$host = '127.0.0.1';
$db   = 'mugucatsuites';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
$pdo = new PDO($dsn, $user, $pass, $options);

$mesaj = "";
$debug_link_activare = "";

// --- 2. AJAX ENDPOINT: Ștergere securizată doar pentru userul logat ---
if (isset($_POST['actiune']) && $_POST['actiune'] == 'ajax_sterge' && isset($_SESSION['logat'])) {
    // Ne asigurăm că ștergem doar dacă id-ul programării îi aparține userului logat
    $stmt = $pdo->prepare("DELETE FROM programari WHERE id=? AND id_utilizator=?");
    if ($stmt->execute([$_POST['id'], $_SESSION['id_utilizator']])) {
        echo "succes";
    } else {
        echo "eroare";
    }
    exit; 
}

// --- 3. VALIDARE CONT ---
if (isset($_GET['token'])) {
    $stmt = $pdo->prepare("UPDATE utilizatori SET cont_activat = 1, token_validare = '' WHERE token_validare = ?");
    $stmt->execute([$_GET['token']]);
    if ($stmt->rowCount() > 0) {
        $mesaj = "Contul tău a fost activat! Te poți autentifica.";
    } else {
        $mesaj = "Token invalid sau cont deja activat.";
    }
}

// --- 4. INREGISTRARE ---
if (isset($_POST['register'])) {
    $email = $_POST['email_reg'];
    $parola = password_hash($_POST['parola_reg'], PASSWORD_DEFAULT);
    $token = bin2hex(random_bytes(16));

    $stmt = $pdo->prepare("SELECT id FROM utilizatori WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->rowCount() > 0) {
        $mesaj = "Acest email este deja folosit!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO utilizatori (email, parola, token_validare) VALUES (?, ?, ?)");
        if ($stmt->execute([$email, $parola, $token])) {
            $link = "http://localhost/mugucatsuites/index.php?token=" . $token; 
            $subiect = "Activare cont MuguCatSuites";
            $corp_mesaj = "Salut! Pentru a activa contul tau, da click pe acest link: " . $link;
            $headers = "From: admin@mugucatsuites.ro";
            
            @mail($email, $subiect, $corp_mesaj, $headers); 

            $mesaj = "Cont creat! Verifică emailul pentru activare.";
            $debug_link_activare = $link; 
        }
    }
}

// --- 5. AUTENTIFICARE ---
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $stmt = $pdo->prepare("SELECT * FROM utilizatori WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($_POST['parola'], $user['parola'])) {
        if ($user['cont_activat'] == 1) {
            $_SESSION['logat'] = true;
            $_SESSION['email'] = $user['email'];
            // SALVĂM ID-UL UTILIZATORULUI ÎN SESIUNE
            $_SESSION['id_utilizator'] = $user['id'];
        } else {
            $mesaj = "Te rugăm să îți activezi contul de pe email mai întâi!";
        }
    } else {
        $mesaj = "Email sau parolă incorecte!";
    }
}

// --- 6. DELOGARE ---
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// --- 7. OPERAȚIUNI CRUD (Create, Update) - Specifice userului ---
if (isset($_SESSION['logat'])) {
    if (isset($_POST['adauga'])) {
        // Inserăm și ID-ul utilizatorului
        $stmt = $pdo->prepare("INSERT INTO programari (id_utilizator, nume_proprietar, nume_pisica, data_checkin, tip_serviciu) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['id_utilizator'], $_POST['nume_proprietar'], $_POST['nume_pisica'], $_POST['data_checkin'], $_POST['tip_serviciu']]);
        $mesaj = "Programare adăugată!";
    }

    if (isset($_POST['modifica'])) {
        // Actualizăm DOAR dacă id_utilizator se potrivește
        $stmt = $pdo->prepare("UPDATE programari SET nume_proprietar=?, nume_pisica=?, data_checkin=?, tip_serviciu=? WHERE id=? AND id_utilizator=?");
        $stmt->execute([$_POST['nume_proprietar'], $_POST['nume_pisica'], $_POST['data_checkin'], $_POST['tip_serviciu'], $_POST['id_programare'], $_SESSION['id_utilizator']]);
        $mesaj = "Programare actualizată!";
    }
}

// PRELUARE DATE DOAR PENTRU USERUL LOGAT
$programari = [];
if (isset($_SESSION['logat'])) {
    // Selectăm doar rândurile unde id_utilizator este egal cu cel din sesiune
    $stmt = $pdo->prepare("SELECT * FROM programari WHERE id_utilizator = ? ORDER BY data_checkin ASC");
    $stmt->execute([$_SESSION['id_utilizator']]);
    $programari = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MuguCatSuites - Hotel de Pisici</title>
    <style>
        :root {
            --primary: #D4A373;
            --secondary: #FAEDCD;
            --bg: #FEFAE0;
            --text: #4A3B32;
            --accent: #CCD5AE;
            --danger: #E07A5F;
        }

        body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: var(--bg); color: var(--text); margin: 0; line-height: 1.6; }
        header { background-color: var(--primary); color: white; padding: 1rem 2rem; text-align: center; }
        .container { max-width: 1000px; margin: 2rem auto; padding: 0 1rem; }
        .card { background: white; border-radius: 12px; padding: 2rem; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 2rem; }
        input[type="text"], input[type="email"], input[type="password"], input[type="date"], select {
            width: 100%; padding: 10px; margin: 8px 0 16px 0; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box;
        }
        button { background-color: var(--primary); color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        button:hover { background-color: #bc8a59; }
        .btn-danger { background-color: var(--danger); }
        .btn-edit { background-color: #E9C46A; color: #333; }
        .alert { background-color: var(--accent); padding: 10px; border-radius: 6px; margin-bottom: 1rem; text-align: center; }
        .debug { background-color: #ffe8a1; border-left: 4px solid #fca311; padding: 10px; margin-bottom:1rem;}
        
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        table, th, td { border: 1px solid #ddd; }
        th, td { padding: 12px; text-align: left; }
        th { background-color: var(--secondary); }

        .auth-container { display: flex; gap: 2rem; flex-wrap: wrap; justify-content: center; }
        .auth-box { flex: 1; min-width: 300px; max-width: 400px; }

        @media (max-width: 768px) {
            table, thead, tbody, th, td, tr { display: block; }
            th { display: none; }
            td { position: relative; padding-left: 50%; border-bottom: 1px solid #eee; }
            td:before { position: absolute; left: 10px; width: 45%; font-weight: bold; content: attr(data-label); }
        }
    </style>
</head>
<body>

    <header>
        <h1>🐾 MuguCatSuites</h1>
        <p>Hotel & Confort pentru felina ta</p>
        <?php if (isset($_SESSION['logat'])): ?>
            <a href="?logout=true" style="color: white; text-decoration: underline;">Deconectare (<?php echo htmlspecialchars($_SESSION['email']); ?>)</a>
        <?php endif; ?>
    </header>

    <div class="container">
        
        <?php if ($mesaj): ?>
            <div class="alert"><?php echo htmlspecialchars($mesaj); ?></div>
        <?php endif; ?>

        <?php if ($debug_link_activare): ?>
            <div class="debug">
                <strong>Simulare Email Localhost:</strong> Deoarece funcția mail() s-ar putea să nu meargă pe XAMPP/WAMP nefăcut, apasă pe acest link generat pentru a simula apăsarea din email: <br>
                <a href="<?php echo $debug_link_activare; ?>">Link de activare a contului</a>
            </div>
        <?php endif; ?>

        <?php if (!isset($_SESSION['logat'])): ?>
            <div class="auth-container">
                <div class="card auth-box">
                    <h2>Autentificare</h2>
                    <form method="POST">
                        <label>Email:</label>
                        <input type="email" name="email" required>
                        <label>Parolă:</label>
                        <input type="password" name="parola" required>
                        <button type="submit" name="login" style="width: 100%;">Intră în cont</button>
                    </form>
                </div>

                <div class="card auth-box">
                    <h2>Creare Cont Nou</h2>
                    <form method="POST">
                        <label>Email valid:</label>
                        <input type="email" name="email_reg" required>
                        <label>Parolă:</label>
                        <input type="password" name="parola_reg" required minlength="4">
                        <button type="submit" name="register" style="width: 100%; background-color: #7f5539;">Înregistrare</button>
                    </form>
                </div>
            </div>

        <?php else: ?>
            <div class="card">
                <h2>Formular Programări</h2>
                <form method="POST">
                    <input type="hidden" name="id_programare" id="id_programare">
                    <input type="text" name="nume_proprietar" id="nume_proprietar" placeholder="Nume Proprietar" required>
                    <input type="text" name="nume_pisica" id="nume_pisica" placeholder="Nume Pisică" required>
                    <input type="date" name="data_checkin" id="data_checkin" required>
                    <select name="tip_serviciu" id="tip_serviciu" required>
                        <option value="Cazare Standard">Cazare Standard</option>
                        <option value="Cazare Premium">Cazare Premium</option>
                        <option value="Ingrijire Medicala">Îngrijire Medicală</option>
                        <option value="Spa & Toaletaj">Spa & Toaletaj</option>
                    </select>
                    <button type="submit" name="adauga" id="btn_adauga">Adaugă</button>
                    <button type="submit" name="modifica" id="btn_modifica" style="display:none;">Salvează Modificarea</button>
                    <button type="button" onclick="resetForm()" id="btn_anuleaza" style="display:none; background-color: #ccc;">Anulează</button>
                </form>
            </div>

            <div class="card">
                <h2>Programările Mele</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Proprietar</th>
                            <th>Pisică</th>
                            <th>Data</th>
                            <th>Serviciu</th>
                            <th>Acțiuni</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($programari as $prog): ?>
                        <tr id="rand-<?php echo $prog['id']; ?>">
                            <td data-label="Proprietar"><?php echo htmlspecialchars($prog['nume_proprietar']); ?></td>
                            <td data-label="Pisică"><?php echo htmlspecialchars($prog['nume_pisica']); ?></td>
                            <td data-label="Data"><?php echo htmlspecialchars($prog['data_checkin']); ?></td>
                            <td data-label="Serviciu"><?php echo htmlspecialchars($prog['tip_serviciu']); ?></td>
                            <td data-label="Acțiuni">
                                <button class="btn-edit" onclick="incarcaDate(<?php echo $prog['id']; ?>, '<?php echo addslashes($prog['nume_proprietar']); ?>', '<?php echo addslashes($prog['nume_pisica']); ?>', '<?php echo $prog['data_checkin']; ?>', '<?php echo $prog['tip_serviciu']; ?>')">Editează</button>
                                
                                <button class="btn-danger" onclick="stergeProgramareAjax(<?php echo $prog['id']; ?>)">Șterge (Ajax)</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($programari)): ?>
                            <tr><td colspan="5" style="text-align:center;">Nu ai adăugat nicio programare încă.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // --- LOGICA PENTRU UPDATE ---
        function incarcaDate(id, prop, pis, data, serv) {
            document.getElementById('id_programare').value = id;
            document.getElementById('nume_proprietar').value = prop;
            document.getElementById('nume_pisica').value = pis;
            document.getElementById('data_checkin').value = data;
            document.getElementById('tip_serviciu').value = serv;

            document.getElementById('btn_adauga').style.display = 'none';
            document.getElementById('btn_modifica').style.display = 'inline-block';
            document.getElementById('btn_anuleaza').style.display = 'inline-block';
            window.scrollTo(0, 0);
        }

        function resetForm() {
            document.getElementById('id_programare').value = '';
            document.getElementById('nume_proprietar').value = '';
            document.getElementById('nume_pisica').value = '';
            document.getElementById('data_checkin').value = '';
            document.getElementById('tip_serviciu').value = 'Cazare Standard';

            document.getElementById('btn_adauga').style.display = 'inline-block';
            document.getElementById('btn_modifica').style.display = 'none';
            document.getElementById('btn_anuleaza').style.display = 'none';
        }

        // --- LOGICA PENTRU AJAX DELETE ---
        function stergeProgramareAjax(idProgramare) {
            if(confirm("Ești sigur că vrei să ștergi această programare?")) {
                let date = new FormData();
                date.append('actiune', 'ajax_sterge');
                date.append('id', idProgramare);

                fetch('index.php', {
                    method: 'POST',
                    body: date
                })
                .then(raspuns => raspuns.text())
                .then(text => {
                    if(text.trim() === 'succes') {
                        let rand = document.getElementById('rand-' + idProgramare);
                        rand.style.transition = "opacity 0.5s";
                        rand.style.opacity = "0"; 
                        setTimeout(() => rand.remove(), 500); 
                    } else {
                        alert("A apărut o eroare la ștergere.");
                    }
                })
                .catch(eroare => console.error('Eroare AJAX:', eroare));
            }
        }
    </script>
</body>
</html>