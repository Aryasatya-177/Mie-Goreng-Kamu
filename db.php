<?php
// db.php

// Tambahkan cek jika class sudah dideklarasikan
if (!class_exists('Database')) {
    class Database
    {
        private $host = "localhost";
        private $db_name = "mie_resto";
        private $username = "root";
        private $password = "";
        public $conn;

        public function getConnection()
        {
            // Reuse connection jika sudah ada dan masih aktif
            if ($this->conn === null) {
                try {
                    $this->conn = new PDO(
                        "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                        $this->username,
                        $this->password,
                        [
                            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                            PDO::ATTR_TIMEOUT => 5, // Timeout 5 detik
                            PDO::ATTR_PERSISTENT => false // Jangan gunakan persistent connection untuk menghindari lock
                        ]
                    );
                    $this->conn->exec("set names utf8");
                } catch (PDOException $exception) {
                    error_log("Koneksi database gagal: " . $exception->getMessage());
                    throw $exception;
                }
            }
            return $this->conn;
        }
    }
}
?>