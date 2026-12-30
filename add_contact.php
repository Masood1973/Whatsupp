<?php
session_start();
require 'db.php'; // Your database connection file

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $current_user_id = $_SESSION['user_id'];
        $search_input = trim($_POST['identifier']); // Phone, email, or username
            $custom_name = trim($_POST['contact_name'] ?? '');

                // 1. Find the user in the system
                    $stmt = $conn->prepare("SELECT id FROM users WHERE phone = ? OR username = ? LIMIT 1");
                        $stmt->bind_param("ss", $search_input, $search_input);
                            $stmt->execute();
                                $result = $stmt->get_result();

                                    if ($target_user = $result->fetch_assoc()) {
                                            $contact_id = $target_user['id'];

                                                    if ($contact_id == $current_user_id) {
                                                                echo json_encode(['status' => 'error', 'message' => 'You cannot add yourself.']);
                                                                            exit;
                                                                                    }

                                                                                            // 2. Insert into contacts table
                                                                                                    $insert = $conn->prepare("INSERT IGNORE INTO contacts (user_id, contact_user_id, contact_name) VALUES (?, ?, ?)");
                                                                                                            $insert->bind_param("iis", $current_user_id, $contact_id, $custom_name);
                                                                                                                    
                                                                                                                            if ($insert->execute()) {
                                                                                                                                        echo json_encode(['status' => 'success', 'message' => 'Contact added.']);
                                                                                                                                                } else {
                                                                                                                                                            echo json_encode(['status' => 'error', 'message' => 'Could not add contact.']);
                                                                                                                                                                    }
                                                                                                                                                                        } else {
                                                                                                                                                                                echo json_encode(['status' => 'error', 'message' => 'User not found.']);
                                                                                                                                                                                    }
                                                                                                                                                                                    }
                                                                                                                                                                                    ?>
                                                                                                                                                                                    