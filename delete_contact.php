<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $current_user_id = $_SESSION['user_id'];
        $contact_id = intval($_POST['contact_user_id']);

            $stmt = $conn->prepare("DELETE FROM contacts WHERE user_id = ? AND contact_user_id = ?");
                $stmt->bind_param("ii", $current_user_id, $contact_id);

                    if ($stmt->execute()) {
                            echo json_encode(['status' => 'success', 'message' => 'Contact deleted.']);
                                } else {
                                        echo json_encode(['status' => 'error', 'message' => 'Failed to delete contact.']);
                                            }
                                            }
                                            ?>
                                            