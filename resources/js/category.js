$(document).ready(function () {
    // Open Category Modal
    $("#openCategoryModal").on("click", function () {
        $("#categoryForm")[0].reset();

        // Clear validation errors
        $(".name_error, .description_error, .is_active_error").text("");

        // Open modal
        $("#categoryModal").removeClass("hidden").addClass("flex");
    });

    // Close Category Modal
    $("#closeCategoryModal, #cancelCategoryModal").on("click", function () {
        $("#categoryModal").addClass("hidden").removeClass("flex");

        // Reset form
        $("#categoryForm")[0].reset();

        // Clear validation errors
        $(".name_error, .description_error, .is_active_error").text("");
    });

    const categoryTable = $("#categoryTable").DataTable({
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
                form.attr("action", form.data("add-url"));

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
                        // Display error below the input
                        $("." + key + "_error").text(value[0]);

                        // Collect validation messages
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
});
