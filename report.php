<?php
// panggil file config untuk koneksi
include 'config.php';

// query ambil data dari tabel (misalnya nama tabelnya "review")
$sql = "SELECT username, bintang, ulasan FROM komen";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Review</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
        }
        h2 {
            text-align: center;
        }
        table {
            width: 80%;
            border-collapse: collapse;
            margin: 20px auto;
        }
        table, th, td {
            border: 1px solid #333;
        }
        th {
            background: #f2f2f2;
            padding: 10px;
        }
        td {
            padding: 8px;
            text-align: center;
        }
    </style>
</head>
<body>
    <h2>Laporan Review Pengguna</h2>
    <table>
        <tr>
            <th>Username</th>
            <th>Jumlah Bintang</th>
            <th>Ulasan</th>
        </tr>
        <?php
        if (mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                echo "<tr>
                        <td>{$row['username']}</td>
                        <td>{$row['bintang']}</td>
                        <td>{$row['ulasan']}</td>
                      </tr>";
            }
        } else {
            echo "<tr><td colspan='3'>Belum ada data review</td></tr>";
        }
        ?>
    </table>
</body>
</html>
