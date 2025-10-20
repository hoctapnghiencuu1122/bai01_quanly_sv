<?php
// src/Models/SinhvienModel.php

namespace HauNp1\Bai01QuanlySv\Models;

//use App\Database;

use HauNp1\Bai01QuanlySv\Database;

use PDO;

class SinhvienModel {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    // Lấy tất cả sinh viên
    // public function getAllStudents() {
    //     $stmt = $this->conn->prepare("SELECT * FROM sinhvien ORDER BY id DESC");
    //     $stmt->execute();
    //     return $stmt->fetchAll(PDO::FETCH_ASSOC);
    // }

     // Nâng cấp hàm getAllStudents để có thể tìm kiếm
     //hàm này đã được thay thế bằng hàm getStudents() MỚI
    // public function getAllStudents($keyword = null) {
    //     // Bắt đầu câu lệnh SQL
    //     $sql = "SELECT * FROM sinhvien";

    //     // Nếu có từ khóa tìm kiếm, thêm điều kiện WHERE
    //     if ($keyword) {
    //         // Sử dụng LIKE để tìm kiếm gần đúng
    //         $sql .= " WHERE name LIKE :keyword";
    //     }

    //     $sql .= " ORDER BY id DESC";

    //     $stmt = $this->conn->prepare($sql);

    //     // Nếu có từ khóa, gán giá trị cho tham số :keyword
    //     if ($keyword) {
    //         // Thêm dấu % vào hai bên từ khóa để tìm kiếm bất kỳ vị trí nào trong chuỗi
    //         $searchKeyword = "%{$keyword}%";
    //         $stmt->bindParam(':keyword', $searchKeyword);
    //     }

    //     $stmt->execute();
    //     return $stmt->fetchAll(PDO::FETCH_ASSOC);
    // }

    // THAY THẾ HÀM CŨ BẰNG HÀM MỚI NÀY
    public function getStudents($keyword = null, $limit = 5, $offset = 0) {
        // --- BƯỚC 1: ĐẾM TỔNG SỐ BẢN GHI ---
        $sqlCount = "SELECT COUNT(*) FROM sinhvien";
        $params = [];

        if ($keyword) {
            $sqlCount .= " WHERE name LIKE :keyword OR email LIKE :keyword OR phone LIKE :keyword";
            $params[':keyword'] = "%{$keyword}%";
        }

        $stmtCount = $this->conn->prepare($sqlCount);
        $stmtCount->execute($params);
        $totalRecords = $stmtCount->fetchColumn();

        // --- BƯỚC 2: LẤY DỮ LIỆU SINH VIÊN THEO PHÂN TRANG ---
        $sqlData = "SELECT * FROM sinhvien";
        if ($keyword) {
            $sqlData .= " WHERE name LIKE :keyword OR email LIKE :keyword OR phone LIKE :keyword";
        }
        $sqlData .= " ORDER BY id DESC LIMIT :limit OFFSET :offset";

        $stmtData = $this->conn->prepare($sqlData);
        
        // Gán các tham số cho câu lệnh lấy dữ liệu
        if ($keyword) {
            $stmtData->bindParam(':keyword', $params[':keyword']);
        }
        $stmtData->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmtData->bindParam(':offset', $offset, PDO::PARAM_INT);
        
        $stmtData->execute();
        $students = $stmtData->fetchAll(PDO::FETCH_ASSOC);

        // --- BƯỚC 3: TRẢ VỀ KẾT QUẢ ---
        return [
            'data' => $students,
            'total' => $totalRecords
        ];
    }

    // Thêm sinh viên mới
    public function addStudent($name, $email, $phone, $avatar) {
        $stmt = $this->conn->prepare("INSERT INTO sinhvien (name, email, phone, avatar) VALUES (:name, :email, :phone, :avatar)");

        // Làm sạch dữ liệu
        $name = htmlspecialchars(strip_tags($name));
        $email = htmlspecialchars(strip_tags($email));
        $phone = htmlspecialchars(strip_tags($phone));

        // Gán dữ liệu vào câu lệnh
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':avatar', $avatar);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // HÀM MỚI: Lấy thông tin một sinh viên theo ID
    public function getStudentById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM sinhvien WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // HÀM MỚI: Cập nhật thông tin sinh viên
    public function updateStudent($id, $name, $email, $phone, $avatar) {
        $stmt = $this->conn->prepare(
            "UPDATE sinhvien SET name = :name, email = :email, phone = :phone, avatar = :avatar WHERE id = :id"
        );

        // Làm sạch dữ liệu
        $name = htmlspecialchars(strip_tags($name));
        $email = htmlspecialchars(strip_tags($email));
        $phone = htmlspecialchars(strip_tags($phone));
        $stmt->bindParam(':avatar', $avatar);

        // Gán dữ liệu vào câu lệnh
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
// HÀM MỚI: Xóa một sinh viên theo ID (bài 4)
    public function deleteStudent($id) {
        $stmt = $this->conn->prepare("DELETE FROM sinhvien WHERE id = :id");
        $stmt->bindParam(':id', $id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    /**
     * Lấy các số liệu thống kê về sinh viên
     */
    public function getStatistics() {
        $sql = "
            SELECT
                COUNT(*) AS total_students,
                SUM(CASE WHEN email LIKE '%@tdu.edu.vn' THEN 1 ELSE 0 END) AS edu_emails,
                SUM(CASE WHEN phone LIKE '09%' THEN 1 ELSE 0 END) AS sdt_09
            FROM
                sinhvien
        ";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

}
