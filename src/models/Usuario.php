<?php

namespace Mikelnavarro\Eurofilm\models;

use Mikelnavarro\Eurofilm\Core\Db;

class Usuario
{
    protected $db;
    public function __construct()
    {
        $this->db = new Db();
    }


    public function registrar($nombre, $username, $email, $pass, $role)
    {
        $passHash = password_hash($pass, PASSWORD_BCRYPT);
        $state = 'Activa';

        $sql = "INSERT INTO users (name, username, email, passwordHash, role, state) VALUES (:name, :username, :email, :password, :role, :state)";
        $this->db->query($sql);
        $this->db->bind(':name', $nombre);
        $this->db->bind(':username', $username);
        $this->db->bind(':email', $email);
        $this->db->bind(':password',   $passHash);
        $this->db->bind(':role',   $role);
        $this->db->bind(':state', $state);
        return $this->db->execute();
    }
    // Funciones
    public function obtenerUsuarioPorUserName($username)
    {
        $sql = "SELECT * FROM users WHERE username = :username";
        $this->db->query($sql);
        $this->db->bind(':username', $username);

        // registro() devuelve el objeto con las propiedades
        return $this->db->registroObj();
    }
    public function obtenerUsuarioPorEmail($email)
    {
        $sql = "SELECT * FROM users WHERE email = :email";
        $this->db->query($sql);
        $this->db->bind(':email', $email);

        // registro() devuelve el objeto con las propiedades
        return $this->db->registroObj();
    }
    public function login($email, $clave)
    {
        $sql = "SELECT * FROM users WHERE email = :email AND password_hash = :clave";
        $this->db->query($sql);
        $this->db->bind(':email', $email);
        $usuario = $this->db->registroObj();
        if ($usuario && isset($usuario->passwordHash) && password_verify($clave, $usuario->passwordHash)) {
            return $usuario;
        }
        return false;
    }
    public function comprobar($email, $clave)
    {
        // 1. Buscamos al usuario solo por email
        $sql = "SELECT * FROM users WHERE email = :email";
        $this->db->query($sql);
        $this->db->bind(':email', $email);

        // Suponiendo que tu método registro() devuelve una fila única
        $fila = $this->db->registro();
        if ($fila) {
            // 2. Extraemos el hash de la base de datos (asegúrate que el nombre de la columna sea correcto)
            $hashed_password = $fila->passwordHash;
            // 3. Verificamos si la clave coincide con el hash
            if (password_verify($clave, $hashed_password)) {
                return $fila; // Retornamos el objeto usuario si es correcto
            } else {
                return false;
            }
        } else {
            return false; // El email no existe
        }
    }
    public function updateProfile($id, $username, $email, $country, $nombre, $bio)
    {
        $sql = "UPDATE users 
            SET username = :username,
                email = :email,
                country = :country,
                name = :name,
                bio = :bio
            WHERE id = :id";

        $this->db->query($sql);
        $this->db->bind(':id', $id);
        $this->db->bind(':username', $username);
        $this->db->bind(':email', $email);
        $this->db->bind(':country', $country);
        $this->db->bind(':name', $nombre);
        $this->db->bind(':bio', $bio);


        return $this->db->execute();
    }
    public function eliminarUsuario($email)
    {
        $sql = "DELETE FROM users WHERE email = :email";
        $this->db->query($sql);
        $this->db->bind(':email', $email);
        $this->db->execute();
    }


    // Buscar usuario
    public function searchUsers($query = '', $country = '')
    {
        $sql = "SELECT id, username, email, bio, country, createdAt
            FROM users
            WHERE 1=1";

        // búsqueda username
        if (!empty($query)) {
            $sql .= " AND username LIKE :query";
        }

        // filtro country
        if (!empty($country)) {
            $sql .= " AND country = :country";
        }
        $sql .= " ORDER BY username DESC";

        $this->db->query($sql);

        if (!empty($query)) {
            $this->db->bind(':query', '%' . $query . '%');
        }

        if (!empty($country)) {
            $this->db->bind(':country', $country);
        }

        return $this->db->registros();
    }
    // Guardar token de reset
    public function saveResetToken($email, $token, $expiresAt)
    {
        $sql = "UPDATE users SET reset_token = :token, reset_token_expires = :expires WHERE email = :email";
        $this->db->query($sql);
        $this->db->bind(':token', $token);
        $this->db->bind(':expires', $expiresAt);
        $this->db->bind(':email', $email);
        return $this->db->execute();
    }
    // Verificar si el token es válido y no ha expirado
    public function verifyResetToken($token)
    {
        $sql = "SELECT id, email FROM users WHERE reset_token = :token AND reset_token_expires > NOW()";
        $this->db->query($sql);
        $this->db->bind(':token', $token);
        return $this->db->registroObj();
    }
    // Cambiar contraseña
    public function changePassword($userId, $newPassword)
    {
        $passwordHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $sql = "UPDATE users SET passwordHash = :password WHERE id = :id";
        $this->db->query($sql);
        $this->db->bind(':password', $passwordHash);
        $this->db->bind(':id', $userId);
        return $this->db->execute();
    }
    // Limpiar token después de cambiar contraseña
    public function clearResetToken($userId)
    {
        $sql = "UPDATE users SET reset_token = NULL, reset_token_expires = NULL WHERE id = :id";
        $this->db->query($sql);
        $this->db->bind(':id', $userId);
        return $this->db->execute();
    }
}
