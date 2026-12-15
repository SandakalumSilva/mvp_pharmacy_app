$(document).ready(function () {
    // Store original Add Category URL
    const addCategoryUrl = $("#categoryForm").attr("action");

    // Open modal
    $("#openCategoryModal").on("click", function () {
        $("#categoryForm")[0].reset();
        $(".name_error, .description_error, .is_active_error").text("");

        $("#categoryForm").attr("action", addCategoryUrl);

        $("#categoryModal h2").text("Add New Category");
        $("#categoryModal p")
            .first()
            .text("Enter the category information below.");
        $("#saveCategoryBtn").prop("disabled", false).text("Save Category");

        $("#categoryModal").removeClass("hidden").addClass("flex");
    });

    // Close modal
    function closeCategoryModal() {
        $("#categoryModal").addClass("hidden").removeClass("flex");
    }

    // Close and reset modal
    $("#closeCategoryModal, #cancelCategoryModal").on("click", function () {
        $("#categoryForm")[0].reset();

        $(".name_error, .description_error, .is_active_error").text("");

        // Restore Add Category action
        $("#categoryForm").attr("action", addCategoryUrl);

        // Restore modal heading
        $("#categoryModal h2").text("Add New Category");

        $("#categoryModal p")
            .first()
            .text("Enter the category information below.");

        // Restore submit button
        $("#saveCategoryBtn").prop("disabled", false).text("Save Category");

        closeCategoryModal();
    });

    // Close when clicking backdrop
    $("#categoryModal").on("click", function (e) {
        if (e.target === this) {
            closeCategoryModal();
        }
    });

    // Close with Escape key
    $(document).on("keydown", function (e) {
        if (e.key === "Escape") {
            closeCategoryModal();
        }
    });
});

// Category DataTable and CRUD
$(document).ready(function () {
    let categoryTable = $("#categoryTable").DataTable({
        processing: true,
        serverSide: true,

        ajax: {
            url: $("#categoryTable").data("url"),
            type: "GET",
        },

        columns: [
            {
                data: "DT_RowIndex",
                name: "DT_RowIndex",
                orderable: false,
                searchable: false,
            },
            {
                data: "name",
                name: "name",
            },
            {
                data: "is_active",
                name: "is_active",
                orderable: false,
                searchable: false,
            },
            {
                data: "action",
                name: "action",
                orderable: false,
                searchable: false,
            },
        ],
    });

    // Add and Update Category
    $("#categoryForm").on("submit", function (e) {
        e.preventDefault();

        // Clear previous validation errors
        $(".name_error, .description_error, .is_active_error").text("");

        let form = $(this);
        let url = form.attr("action");

        // Check whether this is Add or Update
        let isEdit = url.includes("/category/update/");

        let button = $("#saveCategoryBtn");

        button
            .prop("disabled", true)
            .text(isEdit ? "Updating..." : "Saving...");

        $.ajax({
            url: url,
            type: isEdit ? "PUT" : "POST",
            data: form.serialize(),

            success: function (response) {
                // Close modal
                $("#categoryModal").addClass("hidden").removeClass("flex");

                // Reset form
                form[0].reset();

                // Restore Add Category mode
                form.attr("action", addCategoryUrl);

                $("#categoryModal h2").text("Add New Category");

                $("#categoryModal p")
                    .first()
                    .text("Enter the category information below.");

                button.text("Save Category");

                // Show success notification
                notyf.success(response.message);

                // Refresh DataTable
                categoryTable.ajax.reload(null, false);
            },

            error: function (xhr) {
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    let errorMessages = [];

                    $.each(errors, function (key, value) {
                        // Display validation errors
                        $("." + key + "_error").text(value[0]);

                        errorMessages.push(value[0]);
                    });

                    // Show notifications one by one
                    errorMessages.forEach(function (message, index) {
                        setTimeout(function () {
                            notyf.error(message);
                        }, index * 1500);
                    });
                } else {
                    notyf.error(
                        xhr.responseJSON?.message ||
                            "Something went wrong. Please try again.",
                    );
                }
            },

            complete: function () {
                button
                    .prop("disabled", false)
                    .text(isEdit ? "Update Category" : "Save Category");
            },
        });
    });

    // Edit Category
    $(document).on("click", ".edit-category", function (e) {
        e.preventDefault();

        const id = $(this).data("id");

        $.ajax({
            type: "GET",
            url: "/category/edit/" + id,

            success: function (response) {
                // Change modal heading
                $("#categoryModal h2").text("Update Category");

                $("#categoryModal p")
                    .first()
                    .text("Update the category information below.");

                // Change submit button text
                $("#saveCategoryBtn").text("Update Category");

                // Populate form fields
                $("#category_name").val(response.name);
                $("#category_description").val(response.description);

                // Set checkbox status
                $(
                    "#categoryForm input[type='checkbox'][name='is_active']",
                ).prop("checked", Boolean(response.is_active));

                // Change form action to update route
                $("#categoryForm").attr("action", "/category/update/" + id);

                // Clear validation errors
                $(".name_error, .description_error, .is_active_error").text("");

                // Open modal
                $("#categoryModal").removeClass("hidden").addClass("flex");
            },

            error: function (xhr) {
                Swal.fire(
                    "Error",
                    "Unable to fetch category details!",
                    "error",
                );
            },
        });
    });

    // Delete Category
    $(document).on("click", ".delete-category", function () {
        let categoryId = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to recover this category!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6b7280",
            confirmButtonText: "Yes, delete it!",
            cancelButtonText: "Cancel",
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/category/delete/${categoryId}`,
                    type: "GET",

                    headers: {
                        "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr(
                            "content",
                        ),
                    },

                    success: function (response) {
                        Swal.fire({
                            title: "Deleted!",
                            text: response.message,
                            icon: "success",
                            timer: 2000,
                            showConfirmButton: false,
                        });

                        // Refresh DataTable
                        categoryTable.ajax.reload(null, false);
                    },

                    error: function (xhr) {
                        Swal.fire({
                            title: "Error!",
                            text:
                                xhr.responseJSON?.message ||
                                "Something went wrong. Please try again.",
                            icon: "error",
                        });
                    },
                });
            }
        });
    });
});
