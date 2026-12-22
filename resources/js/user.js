$(document).ready(function () {
    const allUserTable = $("#userTable").DataTable({
        processing: true,
        serverSide: true,

        ajax: {
            url: $("#userTable").data("url"),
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
                data: "branches",
                name: "branches",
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

        button
            .prop("disabled", true)
            .text(isEdit ? "Updating..." : "Saving...");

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

                $("#userModal p")
                    .first()
                    .text("Enter the user information below.");

                button.text("Save User");

                // Show success notification
                notyf.success(response.message);

                // Refresh User DataTable
                allUserTable.ajax.reload(null, false);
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

    $(document).on("click", ".edit-user", function (e) {
        e.preventDefault();

        const id = $(this).data("id");

        $.ajax({
            type: "GET",
            url: "/user/edit/" + id,

            success: function (response) {
                // Set user details
                $("#user_name").val(response.name);
                $("#user_email").val(response.email);

                // Reset branch checkboxes
                $(".branch-checkbox").prop("checked", false);

                // Reset default branch dropdown
                $("#default_branch").val("");

                // Select assigned branches
                response.branches.forEach(function (branch) {
                    $('.branch-checkbox[value="' + branch.id + '"]').prop(
                        "checked",
                        true,
                    );

                    // Set default branch
                    if (branch.pivot.is_default == 1) {
                        $("#default_branch").val(branch.id);
                    }
                });

                // Set user role
                $("#user_role").val(response.role);

                // Set update URL
                $("#userForm").attr("action", "/user/update/" + response.id);

                $("#userForm").attr("data-mode", "edit");

                // Open modal
                $("#userModal").removeClass("hidden").addClass("flex");
            },

            error: function (xhr) {
                Swal.fire("Error", "Unable to fetch user details!", "error");
            },
        });
    });

    $(document).on("click", ".delete-user", function () {
        let userId = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to recover this user!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6b7280",
            confirmButtonText: "Yes, delete it!",
            cancelButtonText: "Cancel",
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/user/delete/" + userId,
                    type: "DELETE",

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

                        // Refresh User DataTable
                        allUserTable.ajax.reload(null, false);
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
