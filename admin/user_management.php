<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "furniture_store";

// Tạo kết nối
$conn = new mysqli($servername, $username, $password, $dbname);

// Kiểm tra kết nối
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

// Lấy danh sách người dùng
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sql = "SELECT id, username, role_id, status FROM users";
    $result = $conn->query($sql);
    $users = [];

    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }

    echo json_encode($users);
    exit();
}

// Thêm tài khoản người dùng
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    $username = $data['username'];
    $password = password_hash($data['password'], PASSWORD_BCRYPT); // Mã hóa mật khẩu
    $role_id = $data['role_id'];
    $status = $data['status'];

    $sql = "INSERT INTO users (username, password, role_id, status) VALUES ('$username', '$password', '$role_id', '$status')";

    if ($conn->query($sql) === TRUE) {
        echo json_encode(["message" => "User created successfully"]);
    } else {
        echo json_encode(["error" => "Error creating user: " . $conn->error]);
    }
    exit();
}

// Sửa thông tin tài khoản
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $data = json_decode(file_get_contents("php://input"), true);

    $id = $data['id'];
    $role_id = $data['role_id'];
    $status = $data['status'];

    $sql = "UPDATE users SET role_id = '$role_id', status = '$status' WHERE id = $id";

    if ($conn->query($sql) === TRUE) {
        echo json_encode(["message" => "User updated successfully"]);
    } else {
        echo json_encode(["error" => "Error updating user: " . $conn->error]);
    }
    exit();
}

// Xóa tài khoản người dùng
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    parse_str(file_get_contents("php://input"), $data);

    $id = $data['id'];
    $sql = "DELETE FROM users WHERE id = $id";

    if ($conn->query($sql) === TRUE) {
        echo json_encode(["message" => "User deleted successfully"]);
    } else {
        echo json_encode(["error" => "Error deleting user: " . $conn->error]);
    }
    exit();
}

// Đóng kết nối
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>User Management</h1>
        
        <!-- Bảng danh sách tài khoản -->
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="userTable">
                <!-- Nội dung sẽ được tải động -->
            </tbody>
        </table>

        <!-- Form thêm/sửa tài khoản -->
        <h2>Add/Edit User</h2>
        <form id="userForm">
            <input type="hidden" id="userId">
            <label>Username:</label>
            <input type="text" id="username" required>
            <label>Password:</label>
            <input type="password" id="password">
            <label>Role:</label>
            <select id="role">
                <option value="1">Admin</option>
                <option value="2">Employee</option>
                <option value="3">User</option>
            </select>
            <label>Status:</label>
            <select id="status">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <button type="submit">Save</button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const userTable = document.getElementById('userTable');
            const userForm = document.getElementById('userForm');

            // Lấy danh sách người dùng
            function fetchUsers() {
                fetch('user_management.php')
                    .then(response => response.json())
                    .then(data => {
                        userTable.innerHTML = '';
                        data.forEach(user => {
                            userTable.innerHTML += `
                                <tr>
                                    <td>${user.id}</td>
                                    <td>${user.username}</td>
                                    <td>${user.role_id}</td>
                                    <td>${user.status}</td>
                                    <td>
                                        <button onclick="editUser(${user.id}, '${user.username}', ${user.role_id}, '${user.status}')">Edit</button>
                                        <button onclick="deleteUser(${user.id})">Delete</button>
                                    </td>
                                </tr>
                            `;
                        });
                    });
            }

            // Thêm hoặc chỉnh sửa người dùng
            userForm.addEventListener('submit', function (e) {
                e.preventDefault();

                const id = document.getElementById('userId').value;
                const username = document.getElementById('username').value;
                const password = document.getElementById('password').value;
                const role = document.getElementById('role').value;
                const status = document.getElementById('status').value;

                const method = id ? 'PUT' : 'POST';

                fetch('user_management.php', {
                    method: method,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id, username, password, role_id: role, status }),
                }).then(() => {
                    fetchUsers();
                    userForm.reset();
                });
            });

            // Chỉnh sửa tài khoản
            window.editUser = function (id, username, role, status) {
                document.getElementById('userId').value = id;
                document.getElementById('username').value = username;
                document.getElementById('role').value = role;
                document.getElementById('status').value = status;
            };

            // Xóa tài khoản
            window.deleteUser = function (id) {
                fetch('user_management.php', {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `id=${id}`
                }).then(() => fetchUsers());
            };

            fetchUsers();
        });
    </script>
</body>
</html>
