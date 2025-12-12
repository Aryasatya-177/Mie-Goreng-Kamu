<?php
session_start();
header('Content-Type: application/json');

/**
 * Handle multiple images upload untuk review
 */
function handleMultipleImagesUpload($files, $user_id) {
    $uploadedImages = [];
    $maxFiles = 5;
    $maxSize = 2 * 1024 * 1024; // 2MB
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];

    // Validasi jumlah file
    if (count($files['name']) > $maxFiles) {
        throw new Exception("Maksimal {$maxFiles} gambar yang bisa diupload");
    }

    // Buat folder uploads/review jika belum ada
    $uploadDir = __DIR__ . '/uploads/review/';
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            throw new Exception('Gagal membuat folder upload');
        }
    }

    // Process each file
    for ($i = 0; $i < count($files['name']); $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            continue; // Skip file dengan error
        }

        $file = [
            'name' => $files['name'][$i],
            'type' => $files['type'][$i],
            'tmp_name' => $files['tmp_name'][$i],
            'error' => $files['error'][$i],
            'size' => $files['size'][$i]
        ];

        // Validasi ukuran
        if ($file['size'] > $maxSize) {
            throw new Exception("File '{$file['name']}' melebihi 2MB");
        }

        // Validasi tipe file
        $fileType = mime_content_type($file['tmp_name']);
        if (!$fileType) {
            $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png'];
            if (!in_array($fileExtension, $allowedExtensions)) {
                throw new Exception("File '{$file['name']}' format tidak valid");
            }
        } else {
            if (!in_array($fileType, $allowedTypes)) {
                throw new Exception("File '{$file['name']}' format tidak valid");
            }
        }

        // Generate nama file unik
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $fileName = 'review_' . $user_id . '_' . time() . '_' . uniqid() . '_' . $i . '.' . $fileExtension;
        $filePath = $uploadDir . $fileName;

        // Upload file
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            throw new Exception("Gagal mengupload file '{$file['name']}'");
        }

        $uploadedImages[] = 'uploads/review/' . $fileName;
    }

    return $uploadedImages;
}

/**
 * Handle single image upload untuk review (backward compatibility)
 */
function handleImageUpload($file, $user_id) {
    // Validasi ukuran file (2MB)
    $maxSize = 2 * 1024 * 1024; // 2MB dalam bytes
    if ($file['size'] > $maxSize) {
        throw new Exception('Ukuran file maksimal 2MB');
    }

    // Validasi tipe file
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
    $fileType = mime_content_type($file['tmp_name']);
    
    // Fallback jika mime_content_type tidak tersedia
    if (!$fileType) {
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png'];
        if (!in_array($fileExtension, $allowedExtensions)) {
            throw new Exception('Format file tidak valid. Hanya JPG, JPEG, dan PNG yang diizinkan.');
        }
    } else {
        if (!in_array($fileType, $allowedTypes)) {
            throw new Exception('Format file tidak valid. Hanya JPG, JPEG, dan PNG yang diizinkan.');
        }
    }

    // Buat folder uploads/review jika belum ada
    $uploadDir = __DIR__ . '/uploads/review/';
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            throw new Exception('Gagal membuat folder upload');
        }
    }

    // Generate nama file unik dengan timestamp
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = 'review_' . $user_id . '_' . time() . '_' . uniqid() . '.' . $fileExtension;
    $filePath = $uploadDir . $fileName;

    // Upload file
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        throw new Exception('Gagal mengupload file');
    }

    // Return relative path untuk disimpan di database
    return 'uploads/review/' . $fileName;
}

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Anda harus login terlebih dahulu untuk memberikan komentar',
        'redirect' => 'login.php?redirect=index.php#testimoni-section'
    ]);
    exit;
}

// Cek apakah user adalah pelanggan
if (isset($_SESSION['role']) && $_SESSION['role'] !== 'pelanggan') {
    echo json_encode([
        'success' => false,
        'message' => 'Hanya pelanggan yang dapat memberikan komentar'
    ]);
    exit;
}

// Cek apakah request method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Method tidak diizinkan'
    ]);
    exit;
}

try {
    // Include database connection
    require_once 'db.php';

    $db = new Database();
    $conn = $db->getConnection();

    if (!$conn) {
        throw new Exception("Koneksi database gagal");
    }

    // Ambil data dari POST
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    $komentar = isset($_POST['komentar']) ? trim($_POST['komentar']) : '';
    $user_id = $_SESSION['user_id'];
    
    // Handle upload gambar (single image)
    $image_url = null;
    
    if (isset($_FILES['review_image']) && $_FILES['review_image']['error'] === UPLOAD_ERR_OK) {
        try {
            $image_url = handleImageUpload($_FILES['review_image'], $user_id);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
            exit;
        }
    } elseif (isset($_FILES['review_image']) && $_FILES['review_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        // Ada error saat upload (selain tidak ada file)
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'File terlalu besar (melebihi upload_max_filesize)',
            UPLOAD_ERR_FORM_SIZE => 'File terlalu besar (melebihi MAX_FILE_SIZE)',
            UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh extension'
        ];
        $errorMsg = $errorMessages[$_FILES['review_image']['error']] ?? 'Error saat upload file';
        echo json_encode([
            'success' => false,
            'message' => $errorMsg
        ]);
        exit;
    }

    // Validasi input
    if ($rating < 1 || $rating > 5) {
        echo json_encode([
            'success' => false,
            'message' => 'Rating harus antara 1-5'
        ]);
        exit;
    }

    if (empty($komentar)) {
        echo json_encode([
            'success' => false,
            'message' => 'Komentar tidak boleh kosong'
        ]);
        exit;
    }

    if (strlen($komentar) < 10) {
        echo json_encode([
            'success' => false,
            'message' => 'Komentar minimal 10 karakter'
        ]);
        exit;
    }

    // Ambil nama pelanggan dari database
    $stmt = $conn->prepare("SELECT nama FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode([
            'success' => false,
            'message' => 'User tidak ditemukan'
        ]);
        exit;
    }

    $nama_pelanggan = $user['nama'];
    
    // Ambil email user
    $customer_email = null;
    try {
        $stmt_email = $conn->prepare("SELECT email FROM users WHERE id = ?");
        $stmt_email->execute([$user_id]);
        $customer_email = $stmt_email->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error getting email: " . $e->getMessage());
        // Email tidak wajib, lanjutkan tanpa email
    }

    // Cek apakah user sudah memberikan komentar sebelumnya
    $existing_comment = false;
    try {
        $stmt_check = $conn->prepare("SELECT id FROM comments WHERE user_id = ?");
        $stmt_check->execute([$user_id]);
        $existing_comment = $stmt_check->rowCount() > 0;
    } catch (PDOException $e) {
        error_log("Error checking existing comment: " . $e->getMessage());
        // Jika error, anggap tidak ada komentar sebelumnya
        $existing_comment = false;
    }

    if ($existing_comment) {
        // Update komentar yang sudah ada
        try {
            // Cek apakah kolom image_url ada
            $stmt_check_col = $conn->query("SHOW COLUMNS FROM comments LIKE 'image_url'");
            $hasImageUrl = $stmt_check_col->rowCount() > 0;
            
            if ($hasImageUrl) {
                // Jika ada gambar baru, update image_url
                if ($image_url) {
                    // Hapus gambar lama jika ada
                    $stmt_old = $conn->prepare("SELECT image_url FROM comments WHERE user_id = ?");
                    $stmt_old->execute([$user_id]);
                    $old_image = $stmt_old->fetchColumn();
                    
                    if ($old_image) {
                        // Handle JSON array (backward compatibility) atau string
                        $old_images = json_decode($old_image, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($old_images)) {
                            // Multiple images - hapus semua
                            foreach ($old_images as $old_img) {
                                if ($old_img && file_exists(__DIR__ . '/' . $old_img)) {
                                    @unlink(__DIR__ . '/' . $old_img);
                                }
                            }
                        } else {
                            // Single image
                            if (file_exists(__DIR__ . '/' . $old_image)) {
                                @unlink(__DIR__ . '/' . $old_image);
                            }
                        }
                    }
                    
                    $stmt_update = $conn->prepare("
                        UPDATE comments 
                        SET customer_name = ?, customer_email = ?, message = ?, rating = ?, image_url = ?, status = 'active', updated_at = NOW()
                        WHERE user_id = ?
                    ");
                    $stmt_update->execute([$nama_pelanggan, $customer_email, $komentar, $rating, $image_url, $user_id]);
                } else {
                    $stmt_update = $conn->prepare("
                        UPDATE comments 
                        SET customer_name = ?, customer_email = ?, message = ?, rating = ?, status = 'active', updated_at = NOW()
                        WHERE user_id = ?
                    ");
                    $stmt_update->execute([$nama_pelanggan, $customer_email, $komentar, $rating, $user_id]);
                }
            } else {
                $stmt_update = $conn->prepare("
                    UPDATE comments 
                    SET customer_name = ?, customer_email = ?, message = ?, rating = ?, status = 'active', updated_at = NOW()
                    WHERE user_id = ?
                ");
                $stmt_update->execute([$nama_pelanggan, $customer_email, $komentar, $rating, $user_id]);
            }

            echo json_encode([
                'success' => true,
                'message' => 'Komentar Anda berhasil diperbarui!'
            ]);
            exit;
        } catch (PDOException $e) {
            error_log("Error updating comment: " . $e->getMessage());
            throw new Exception("Gagal memperbarui komentar: " . $e->getMessage());
        }
    } else {
        // Insert komentar baru ke tabel comments
        try {
            // Cek apakah kolom image_url ada
            $stmt_check_col = $conn->query("SHOW COLUMNS FROM comments LIKE 'image_url'");
            $hasImageUrl = $stmt_check_col->rowCount() > 0;
            
            if ($hasImageUrl && $image_url) {
                $stmt_insert = $conn->prepare("
                    INSERT INTO comments (user_id, customer_name, customer_email, message, rating, image_url, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, 'active', NOW())
                ");
                $stmt_insert->execute([$user_id, $nama_pelanggan, $customer_email, $komentar, $rating, $image_url]);
            } else {
                $stmt_insert = $conn->prepare("
                    INSERT INTO comments (user_id, customer_name, customer_email, message, rating, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, 'active', NOW())
                ");
                $stmt_insert->execute([$user_id, $nama_pelanggan, $customer_email, $komentar, $rating]);
            }

            echo json_encode([
                'success' => true,
                'message' => 'Terima kasih! Komentar Anda berhasil dikirim dan akan muncul di halaman admin.'
            ]);
            exit;
        } catch (PDOException $e) {
            error_log("Error inserting comment: " . $e->getMessage());
            error_log("SQL Error Info: " . print_r($stmt_insert->errorInfo(), true));
            throw new Exception("Gagal menyimpan komentar: " . $e->getMessage());
        }
    }

} catch (PDOException $e) {
    // Log error untuk debugging
    error_log("Database Error: " . $e->getMessage());
    error_log("SQL State: " . $e->getCode());
    error_log("Error Info: " . print_r($e->errorInfo, true));

    // Tampilkan pesan error yang lebih user-friendly
    $errorMessage = 'Terjadi kesalahan database';
    if (strpos($e->getMessage(), 'SQLSTATE') !== false) {
        $errorMessage = 'Terjadi kesalahan saat menyimpan komentar. Silakan coba lagi.';
    }

    echo json_encode([
        'success' => false,
        'message' => $errorMessage,
        'debug' => (defined('DEBUG') && DEBUG) ? $e->getMessage() : null
    ]);

} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());

    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan: ' . $e->getMessage()
    ]);
}
?>