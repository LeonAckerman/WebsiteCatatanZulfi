<?php
//Setup database
$host = "localhost";
$username = "root";
$password = "";
$dbname = "todolist";

//Membuat koneksi ke database
$conn = new mysqli($host, $username, $password, $dbname);

//cek koneksi
if ($conn->connect_error) {
    die("connection failed: " . $conn->connect_error);
}

// membuat tabel lewat kode editor
$sql = "CREATE TABLE IF NOT EXISTS tugas (
id INT AUTO_INCREMENT PRIMARY KEY,
nama_tugas VARCHAR(255) NOT NULL,
status_tugas ENUM('Biasa','Cukup','Penting') DEFAULT 'Cukup',
status_selesai ENUM('Selesai','Belum Selesai') DEFAULT 'Belum Selesai',
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
tanggal_tugas DATE)";
$conn->query($sql);

// Otomatis Menambahkan data baru ke dalam tabel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task'])) {
    $nama_tugas = $conn->real_escape_string($_POST['nama_tugas']);
    $status_tugas = $conn->real_escape_string($_POST['status_tugas']);
    $status_selesai = $conn->real_escape_string($_POST['status_selesai']);
    $tanggal_tugas = $conn->real_escape_string($_POST['tanggal_tugas']);

    if (!empty($nama_tugas) && !empty($status_tugas) && !empty($tanggal_tugas)) {
        $stmt = $conn->prepare("INSERT INTO tugas (nama_tugas, status_tugas, status_selesai, tanggal_tugas) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $nama_tugas, $status_tugas, $status_selesai, $tanggal_tugas);
        $stmt->execute();
        $stmt->close();
    }
}

// Memperbarui Data Dalam Tabel Database
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_task'])) {
    $id = (int)$_POST['task_id'];
    $nama_tugas = $conn->real_escape_string($_POST['nama_tugas']);
    $status_tugas = $conn->real_escape_string($_POST['status_tugas']);
    $status_selesai = $conn->real_escape_string($_POST['status_selesai']);
    $tanggal_tugas = $conn->real_escape_string($_POST['tanggal_tugas']);
    
    if (!empty($nama_tugas) && !empty($status_tugas) && !empty($tanggal_tugas)) {
        $stmt = $conn->prepare("UPDATE tugas SET nama_tugas = ?, status_tugas = ?, status_selesai = ?, tanggal_tugas = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $nama_tugas, $status_tugas, $status_selesai, $tanggal_tugas, $id);
        $stmt->execute();
        $stmt->close();
    }
}

// Handle deleting a task
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM tugas WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

// mengambil semua tugas
$result = $conn->query("SELECT * FROM tugas ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0"> 
<title>To-Do List Zulfi RPL</title>
<style>
/* Same styling as before with minor updates for the new 'task date' */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Roboto', sans-serif;
    background: linear-gradient(135deg, #ffffffff, #000000ff);
    height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #fff;
}

h1 {
    font-size: 3rem;
    margin-bottom: 20px;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
}

.form-container {
    display: flex;
    gap: 10px;
    margin-bottom: 30px;
    justify-content: center;
}

input[type="text"], select, input[type="date"] {
    padding: 12px;
    font-size: 1rem;
    border-radius: 8px;
    border: none;
    width: 220px;
    outline: none;
    transition: all 0.3s ease-in-out;
}

input[type="text"]:focus, select:focus, input[type="date"]:focus {
    border: 2px solid #FF6F61;
    box-shadow: 0 0 10px rgba(255, 111, 97, 0.5);
}

button {
    background-color: #FF6F61;
    color: white;
    border: none;
    padding: 12px 25px;
    font-size: 1rem;
    border-radius: 8px;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

button:hover {
    background-color: #D46A6A;
}

.task-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    width: 90%;
    max-width: 900px;
    margin-top: 30px;
}

.task-item {
    background-color: #fff;
    color: #333;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.task-item:hover {
    transform: translateY(-10px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
}

.task-item input[type="text"],
.task-item select,
.task-item input[type="date"] {
    width: calc(100% - 20px);
    margin-bottom: 10px;
}

.task-item button {
    width: 100%;
    padding: 10px;
    background-color: #4CAF50;
    border-radius: 8px;
    font-size: 1rem;
    margin-top: 10px;
}

.task-item .delete {
    background-color: #FF4C4C;
    margin-top: 5px;
    width: 100%;
}

.task-item button:hover {
    background-color: #45a049;
}

.task-item .delete:hover {
    background-color: #e33b3b;
}

.task-item .task-date {
    font-size: 0.9rem;
    color: #666;
    margin-top: 10px;
}
</style>
</head>
<body>
<br></br>
<br></br>
<br></br>
<img src="F.png" width="250" heihgt="250">

<h1>Catatan Khusus by Zulfi</h1>

<!-- Form untuk menambah tugas -->
<div class="form-container">
    <form method="POST" action="">
        <input type="text" name="nama_tugas" placeholder="Tambahkan tugas baru..." required>

        <select name="status_tugas" required>
            <option value="Biasa">Biasa</option>
            <option value="Cukup">Cukup Penting</option>
            <option value="Penting">Penting Sekali</option>
        </select>

        <select name="status_selesai" required>
            <option value="Belum Selesai">Belum Selesai</option>
            <option value="Selesai">Selesai</option>
        </select>

        <input type="date" name="tanggal_tugas" required>
        <button type="submit" name="add_task">Tambah List</button>
    </form>
</div>

<!-- Menampilkan daftar tugas -->
<div class="task-list">
    <?php while ($row = $result->fetch_assoc()): ?>
    <div class="task-item" data-status="<?= $row['status_selesai'] ?>">
        <form method="POST" action="">
            <input type="hidden" name="task_id" value="<?= $row['id'] ?>">
            <input type="text" name="nama_tugas" value="<?= htmlspecialchars($row['nama_tugas']) ?>" required>

            <select name="status_tugas" required>
                <option value="Biasa" <?= $row['status_tugas'] == 'Biasa' ? 'selected' : '' ?>>Biasa</option>
                <option value="Cukup" <?= $row['status_tugas'] == 'Cukup' ? 'selected' : '' ?>>Cukup</option>
                <option value="Penting" <?= $row['status_tugas'] == 'Penting' ? 'selected' : '' ?>>Penting</option>
            </select>

            <select name="status_selesai" required>
                <option value="Belum Selesai" <?= $row['status_selesai'] == 'Belum Selesai' ? 'selected' : '' ?>>Belum Selesai</option>
                <option value="Selesai" <?= $row['status_selesai'] == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
            </select>

            <input type="date" name="tanggal_tugas" value="<?= $row['tanggal_tugas'] ?>" required>
            <button type="submit" name="edit_task">Edit</button>
        </form>

        <form method="GET" action="" onsubmit="return confirm('Apakah yakin menghapus list?');">
            <input type="hidden" name="delete" value="<?= $row['id'] ?>">
            <button type="submit" class="delete">Hapus</button>
        </form>

        <div class="task-date">Tanggal: <?= date("F j, Y", strtotime($row["tanggal_tugas"])) ?></div>
    </div>
    <?php endwhile; ?>
</div>

</body>
</html>

<?php
$conn->close();
?>