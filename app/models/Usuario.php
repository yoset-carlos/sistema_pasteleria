<?php
// app/models/Usuario.php

class Usuario extends Model {
    
    public function findByUsername($username) {
        $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE usuario = :usuario LIMIT 1");
        $stmt->execute(['usuario' => $username]);
        return $stmt->fetch();
    }
    
    // CRUD Methods
    public function getAll() {
        return $this->db->query("SELECT * FROM usuarios ORDER BY nombre_completo ASC")->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function exists($usuario) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = ?");
        $stmt->execute([$usuario]);
        return $stmt->fetchColumn() > 0;
    }

    public function create($nombre, $usuario, $password, $rol) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("INSERT INTO usuarios (nombre_completo, usuario, password, rol) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$nombre, $usuario, $hash, $rol]);
    }

    public function update($id, $nombre, $rol, $estado) {
        $stmt = $this->db->prepare("UPDATE usuarios SET nombre_completo = ?, rol = ?, estado = ? WHERE id = ?");
        return $stmt->execute([$nombre, $rol, $estado, $id]);
    }

    public function updatePassword($id, $password) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
        return $stmt->execute([$hash, $id]);
    }
}
