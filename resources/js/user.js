$(document).ready(function () {
    $("#openUserModal").on("click", function () {
        $("#userForm")[0].reset();

        // Clear validation errors
        $(
            ".name_error, .email_error, .phone_error, .role_error, .branches_error, .default_branch_error",
        ).text("");

        // Open modal
        $("#userModal").removeClass("hidden").addClass("flex");
    });

    // Close User Modal
    $("#closeUserModal, #cancelUserModal").on("click", function () {
        $("#userModal").addClass("hidden").removeClass("flex");

        // Reset form
        $("#userForm")[0].reset();

        // Clear validation errors
        $(
            ".name_error, .email_error, .phone_error, .role_error, .branches_error, .default_branch_error",
        ).text("");
    });


$("#userForm").on("submit", function (e) {
    e.preventDefault();

    // Clear previous validation errors
    $(
        ".name_error, .email_error, .phone_error, .role_error, .branches_error, .default_branch_error",
    ).text("");

    let form = $(this);
    let url = form.attr("action");

    // Check whether this is Add or Update
    let isEdit = url.includes("/user/update/");

    let button = $("#saveUserBtn");

    button.prop("disabled", true).text(isEdit ? "Updating..." : "Saving...");

    $.ajax({
        url: url,
        type: isEdit ? "PUT" : "POST",
        data: form.serialize(),

        success: function (response) {
            // Close modal
            $("#userModal").addClass("hidden").removeClass("flex");

            // Reset form
            form[0].reset();

            // Restore Add User mode
            form.attr("action", form.data("add-url"));

            $("#userModal h2").text("Add New User");

            $("#userModal p").first().text("Enter the user information below.");

            button.text("Save User");

            // Show success notification
            notyf.success(response.message);

            // Refresh User DataTable
            userTable.ajax.reload(null, false);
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
                .text(isEdit ? "Update User" : "Save User");
        },
    });
});

});
