<?php
$host = 'localhost';
$dbname = 'warkop_hs'; //ganti pake nama database kalian di dbeaver 
$user = 'postgres';
$password = 'nada0720'; //ganti pake password kalian

$conn = pg_connect("host=$host dbname=$dbname user=$user 
password=$password");
if (!$conn) {
    die("Koneksi gagal: " . pg_last_error());
}

// Set search_path ke public
pg_query($conn, "SET search_path TO public");
?>