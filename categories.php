<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

// Check if the user is an admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403); // Forbidden
    echo "Unauthorized access.";
    exit;
}

require_once __DIR__ . '/includes/db.php';

$categories = [];
$result = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}
$conn->close();

$page_title = "Manage Categories";
include_once __DIR__ . '/templates/layout.php';
?>

<div class="container mt-4">
    <h2 class="mb-4">Manage Categories</h2>

    <div id="alert-placeholder"></div>

    <div class="card">
        <div class="card-header">
            Category List
        </div>
        <div class="card-body">
            <table class="table table-striped table-bordered" id="categoriesTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Category Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?= htmlspecialchars($category['id']) ?></td>
                                <td><?= htmlspecialchars($category['name']) ?></td>
                                <td>
                                    <button type="button" class="btn btn-danger btn-sm delete-category-btn" data-id="<?= $category['id'] ?>">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center">No categories found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-labelledby="deleteCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteCategoryModalLabel">Confirm Deletion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete this category? This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteCategoryBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#categoriesTable').DataTable();

    let categoryToDeleteId;
    let $rowToDelete;

    // Show delete confirmation modal
    $(document).on('click', '.delete-category-btn', function() {
        categoryToDeleteId = $(this).data('id');
        $rowToDelete = $(this).closest('tr');
        $('#deleteCategoryModal').modal('show');
    });

    // Handle actual deletion when confirmed
    $('#confirmDeleteCategoryBtn').on('click', function() {
        $.ajax({
            url: 'delete_category.php',
            type: 'POST',
            data: {
                id: categoryToDeleteId,
                // Add CSRF token if you have one
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showAlert('<strong>Success!</strong> ' + response.message, 'success');
                    $('#deleteCategoryModal').modal('hide');
                    // Remove the row from the DataTable
                    $('#categoriesTable').DataTable().row($rowToDelete).remove().draw();
                } else {
                    showAlert('<strong>Error!</strong> ' + response.message, 'danger');
                    $('#deleteCategoryModal').modal('hide');
                }
            },
            error: function(xhr) {
                let errorMsg = 'Could not delete category.';
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    errorMsg = xhr.responseJSON.error;
                }
                showAlert(`<strong>Error!</strong> ${errorMsg}`, 'danger');
                $('#deleteCategoryModal').modal('hide');
            }
        });
    });

    // Helper function to show alerts
    function showAlert(message, type) {
        $('#alert-placeholder').html(`<div class="alert alert-${type} alert-dismissible fade show" role="alert">${message}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>`);
    }
});
</script>