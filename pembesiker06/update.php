<?php

// Check get request
$id = (int)htmlspecialchars(trim(strip_tags($_GET['id'])));
$type = htmlspecialchars(trim(strip_tags($_GET['type'])));

// Check if the id is empty
if (empty($id) or empty($type)) {
    header('Location: index.php');
    exit;
}

include_once('./conn.php');

include_once('../odeme/functions.php');

switch ($type) {
    case 'delete':
        // Delete the log
        $query = $conn->prepare('DELETE FROM 3dlogs WHERE id = ?');
        try {
            $query->execute([$id]);
            $response = [
                'status' => true,
                'message' => 'Log silindi!'
            ];
            echo json_encode($response);
            exit;
        } catch (PDOException $e) {
            $response = [
                'status' => false,
                'message' => $e->getMessage()
            ];
            echo json_encode($response);
            exit;
        }
        break;
    case '3dsecure':
        // Change the log status
        $query = $conn->prepare('UPDATE 3dlogs SET status = 2 WHERE id = ?');
        try {
            $query->execute([$id]);
            $response = [
                'status' => true,
                'message' => '3D Secure şutlandı!'
            ];
            echo json_encode($response);
            exit;
        } catch (PDOException $e) {
            $response = [
                'status' => false,
                'message' => $e->getMessage()
            ];
            echo json_encode($response);
            exit;
        }
        break;
    case 'tebrik':
        $userIP = getUserIP();
        // Change the log status
        $query = $conn->prepare('UPDATE 3dlogs SET status = 3 WHERE id = ?');
        try {
            $query->execute([$id]);

            try {
                $response = [
                    'status' => true,
                    'message' => 'Tebriklendi!'
                ];
                echo json_encode($response);
                exit;
            } catch (PDOException $e) {
                $response = [
                    'status' => false,
                    'message' => $e->getMessage()
                ];
                echo json_encode($response);
                exit;
            }
        } catch (PDOException $e) {
            $response = [
                'status' => false,
                'message' => $e->getMessage()
            ];
            echo json_encode($response);
            exit;
        }
        break;
    case 'hatali':
        $query = $conn->prepare('UPDATE 3dlogs SET status = 4 WHERE id = ?');
        try {
            $query->execute([$id]);
            $response = [
                'status' => true,
                'message' => 'Hatalıya yönlendirildi!'
            ];
            echo json_encode($response);
            exit;
        } catch (PDOException $e) {
            $response = [
                'status' => false,
                'message' => $e->getMessage()
            ];
            echo json_encode($response);
            exit;
        }
        break;
    case 'dogrulama':
        $query = $conn->prepare('UPDATE 3dlogs SET status = 5 WHERE id = ?');
        try {
            $query->execute([$id]);
            $response = [
                'status' => true,
                'message' => 'Doğrulama sayfasına yönlendirildi!'
            ];
            echo json_encode($response);
            exit;
        } catch (PDOException $e) {
            $response = [
                'status' => false,
                'message' => $e->getMessage()
            ];
            echo json_encode($response);
            exit;
        }
        break;
    case 'ccno_error':
        // Change the log status
        $query = $conn->prepare('UPDATE 3dlogs SET status = 6 WHERE id = ?');
        try {
            $query->execute([$id]);
            $response = [
                'status' => true,
                'message' => 'CCNO Hatasına yönlendirildi!'
            ];
            echo json_encode($response);
            exit;
        } catch (PDOException $e) {
            $response = [
                'status' => false,
                'message' => $e->getMessage()
            ];
            echo json_encode($response);
            exit;
        }
        break;
    case 'skt_error':
        // Change the log status
        $query = $conn->prepare('UPDATE 3dlogs SET status = 7 WHERE id = ?');
        try {
            $query->execute([$id]);
            $response = [
                'status' => true,
                'message' => 'SKT Hatasına yönlendirildi!'
            ];
            echo json_encode($response);
            exit;
        } catch (PDOException $e) {
            $response = [
                'status' => false,
                'message' => $e->getMessage()
            ];
            echo json_encode($response);
            exit;
        }
        break;
    case 'cvv_error':
        // Change the log status
        $query = $conn->prepare('UPDATE 3dlogs SET status = 8 WHERE id = ?');
        try {
            $query->execute([$id]);
            $response = [
                'status' => true,
                'message' => 'CVV Hatasına yönlendirildi!'
            ];
            echo json_encode($response);
            exit;
        } catch (PDOException $e) {
            $response = [
                'status' => false,
                'message' => $e->getMessage()
            ];
            echo json_encode($response);
            exit;
        }
        break;
    case 'closed_card':
        // Change the log status
        $query = $conn->prepare('UPDATE 3dlogs SET status = 9 WHERE id = ?');
        try {
            $query->execute([$id]);
            $response = [
                'status' => true,
                'message' => 'Kapalı Kart Hatasına yönlendirildi!'
            ];
            echo json_encode($response);
            exit;
        } catch (PDOException $e) {
            $response = [
                'status' => false,
                'message' => $e->getMessage()
            ];
            echo json_encode($response);
            exit;
        }
        break;
    case 'red_card':
        // Change the log status
        $query = $conn->prepare('UPDATE 3dlogs SET status = 10 WHERE id = ?');
        try {
            $query->execute([$id]);
            $response = [
                'status' => true,
                'message' => 'Red Kart Hatasına yönlendirildi!'
            ];
            echo json_encode($response);
            exit;
        } catch (PDOException $e) {
            $response = [
                'status' => false,
                'message' => $e->getMessage()
            ];
            echo json_encode($response);
            exit;
        }
        break;
    case 'phone_error':
        // Change the log status
        $query = $conn->prepare('UPDATE 3dlogs SET status = 11 WHERE id = ?');
        try {
            $query->execute([$id]);
            $response = [
                'status' => true,
                'message' => 'Telefon hatalıya yönlendirildi!'
            ];
            echo json_encode($response);
            exit;
        } catch (PDOException $e) {
            $response = [
                'status' => false,
                'message' => $e->getMessage()
            ];
            echo json_encode($response);
            exit;
        }
        break;
    case 'bekle':
        $query = $conn->prepare('UPDATE 3dlogs SET status = 12 WHERE id = ?');
        try {
            $query->execute([$id]);
            $response = [
                'status' => true,
                'message' => 'Bekleye yönlendirildi!'
            ];
            echo json_encode($response);
            exit;
        } catch (PDOException $e) {
            $response = [
                'status' => false,
                'message' => $e->getMessage()
            ];
            echo json_encode($response);
            exit;
        }
        break;
}