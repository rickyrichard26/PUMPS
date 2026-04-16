<?php
include 'db_connection.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Pastikan user sudah login
if (!isset($_SESSION['user'])) {
    die("Unauthorized");
}

if (!isset($_SESSION['post_id'])) {
    die("Error: SESSION post_id is not set");
}

$parent_id = $_SESSION['post_id'];

$user_id = $_SESSION['user']['id'];
if (!isset($_SESSION['user']['role'])) {
    // Jika belum, ambil role dari database
    $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $_SESSION['user']['role'] = $row['role']; // Simpan ke session
    }
    $stmt->close();
}
$user_role = $_SESSION['user']['role'] ?? null;

// Ambil postingan dari database
$stmt = $conn->prepare("
    SELECT open_posts.*, users.fullname AS username, users.profile_image 
    FROM open_posts 
    JOIN users ON open_posts.user_id = users.id 
    WHERE open_posts.parent_id = ?
    ORDER BY open_posts.created_at ASC
");

$stmt->bind_param("i", $parent_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo '<div class="card p-3 mb-3 shadow-sm rounded">'; // Card container

        echo '<div class="d-flex flex-column flex-md-row align-items-start">';

        // Post Image (If available)
        if (!empty($row['image'])) {
            echo '<div class="me-md-3 mb-2 mb-md-0" style="flex-shrink: 0;">';
            echo '<img src="' . htmlspecialchars($row['image']) . '" class="post-img rounded" onclick="showImageModal(this.src)">';
            echo '</div>';
        }

        // Right Section (Username + Timestamp + Content)
        echo '<div class="w-100">';

        // Username + Timestamp
        $profile_pic = !empty($row['profile_image']) ? htmlspecialchars($row['profile_image']) : 'default_profile.png';
        echo '<div class="user-box d-inline-block mb-2 p-2 rounded">';
        echo '<div class="d-flex align-items-center">';
        echo '<img src="' . $profile_pic . '" class="profile-pic rounded-circle me-2">';
        echo '<div>';
        echo '<strong>' . htmlspecialchars($row['username']) . '</strong><br>';
        echo '<small class="text-muted">🕒 ' . date('d M Y H:i', strtotime($row['created_at'])) . '</small>';
        echo '</div>';
        echo '</div>';
        echo '</div>'; 

        // Post Content
        echo '<p style="font-size:' . htmlspecialchars($row['font_size']) . 'px;">' . nl2br(htmlspecialchars($row['content'])) . '</p>';

        // Buttons Section
        echo '<div class="mt-2 d-flex flex-column flex-md-row gap-2">';

        // Edit & Delete Buttons (If user owns the post)
        if ($row['user_id'] == $user_id || $user_role == '3') {
            echo '<button type="button" class="btn btn-primary btn-sm btn-edit-post"
                    data-id="' . $row['id'] . '" 
                    data-title="' . (isset($row['title']) ? htmlspecialchars($row['title']) : '') . '"
                    data-content="' . htmlspecialchars($row['content']) . '" 
                    data-font-size="' . $row['font_size'] . '">
                    Edit Post
                </button>';

            echo '<button type="button" class="btn btn-danger btn-sm btn-delete-post"
                    data-id="' . $row['id'] . '">
                    Delete Post
                </button>';
        } 
        // Reply Button (Only if not the post owner)
        else {
            echo '<button class="btn btn-info btn-sm text-white btn-reply"
                    data-id="' . $row['id'] . '" 
                    data-mention="@' . htmlspecialchars($row['username']) . '">
                    Reply
                </button>';
        }

        echo '</div>'; // Close buttons section
        echo '</div>'; // Close right section
        echo '</div>'; // Close flex container
        echo '</div>'; // Close card
    }
} else {
    echo '<div class="alert alert-warning text-center">It seems the field is empty, be the first to interact with others!</div>';
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum</title>
    <style>

.card {
    background: linear-gradient(135deg, #f8fbff, #eaf2ff);
    border-radius: 10px;
    box-shadow: 0px 2px 10px rgba(0, 0, 0, 0.1);
    padding: 15px;
    transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
    position: relative;
   
}

.card:hover {
    transform: scale(1.002);
    box-shadow: 0px 0px 20px #008CFF, /* Glow utama */
                0px 0px 40px rgba(0, 140, 255, 0.8), /* Glow sekunder */
                inset 0px 0px 10px rgba(0, 140, 255, 0.6); /* Glow dari dalam */
    border: 1px rgb(136, 189, 236); /* Pertegas border saat hover */
}

    .post-img {
    max-width: 250px;
    height: auto;
    object-fit: cover;
    border-radius: 10px;
    transition: box-shadow 0.3s ease-in-out;
}
.post-img:hover {
    box-shadow: 0px 0px 15px rgba(255, 193, 7, 0.8);
    cursor: pointer;
}
.profile-pic {
    width: 35px;
    height: 35px;
    object-fit: cover;
    border-radius: 50%;
}
.user-box {
    padding: 10px 15px; 
    background-color: rgba(185, 207, 238, 0.85);
    border: 1px solid #e0e0e0;
    padding: 8px;
    border-radius: 8px;
    font-weight: bold;

}

.btn-edit-post, .btn-delete-post {
    width: auto; /* Ukuran menyesuaikan teks */
    padding: 5px 10px; /* Perkecil padding agar tombol lebih kecil */
    font-size: 14px; /* Ukuran teks lebih kecil */
    display: inline-block; /* Agar tidak full width */
}


    </style>
</head>
<body>
<!-- Modal Edit Post -->
<div class="modal fade" id="editPostModal" tabindex="-1" aria-labelledby="editPostModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editPostModalLabel">Edit Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="postForm" action="save_forum_post.php" method="POST" enctype="multipart/form-data">
    <input type="hidden" id="post_id" name="post_id" value=""> <!-- ID post jika ini edit -->
    
    <div class="mb-3">
        <label class="form-label">Font Size (15-25)</label>
        <input type="number" class="form-control" name="font_size" min="15" max="25" value="15">
    </div>

    <div class="mb-3">
        <label class="form-label">Content</label>
        <textarea id="postContent" class="form-control" name="content" rows="3" required></textarea>
    </div>

    <div class="mb-3">
        <label class="form-label">Upload Image</label>
        <input type="file" class="form-control" name="image">
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Post</button>
    </div>
</form>

        </div>
    </div>
</div>

<script>
  document.addEventListener("DOMContentLoaded", function () {
      document.querySelectorAll(".btn-edit-post").forEach(button => {
          button.addEventListener("click", function () {
              const postId = this.getAttribute("data-id");
              const content = this.getAttribute("data-content");
              const fontSize = this.getAttribute("data-font-size");

              document.getElementById("post_id").value = postId;
              document.getElementById("postContent").value = content;
              document.querySelector("input[name='font_size']").value = fontSize;

              var postModal = new bootstrap.Modal(document.getElementById("postModal"));
              postModal.show();
          });
      });

      
      document.querySelectorAll(".btn-delete-post").forEach(button => {
          button.addEventListener("click", function () {
              const postId = this.getAttribute("data-id");
              if (confirm("Are you sure you want to delete this post?")) {
                  fetch("delete_forum_post.php", {
                      method: "POST",
                      headers: { "Content-Type": "application/x-www-form-urlencoded" },
                      body: "id=" + postId
                  })
                  .then(response => response.text())
                  .then(data => {
                      if (data === "success") {
                          alert("Post deleted successfully!");
                          location.reload();
                      } else {
                          alert("Failed to delete post.");
                      }
                  });
              }
          });
      });

      
      document.querySelectorAll(".btn-reply").forEach(button => {
          button.addEventListener("click", function () {
              const mention = this.getAttribute("data-mention");

              document.getElementById("postContent").value = mention + " "; 

              document.getElementById("post_id").value = "";

              var postModal = new bootstrap.Modal(document.getElementById("postModal"));
              postModal.show();
          });
      });

  });
</script>

</body>
</html>




