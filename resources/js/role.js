$(document).ready(function () {
    const allRoleTable = $("#roleTable").DataTable({
        processing: true,
        serverSide: true,

        ajax: {
            url: $("#roleTable").data("url"),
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
                data: "action",
                name: "action",
                orderable: false,
                searchable: false,
            },
        ],
    });

    $("#openRoleModal").on("click", function () {
        $("#roleForm")[0].reset();
        $(".role_name_error").text("");

        $("#roleModal").removeClass("hidden").addClass("flex");
    });

    $("#closeRoleModal, #cancelRoleModal").on("click", function () {
        $("#saveRoleBtn").text("Save Role");
        $("#roleModal h2").text("Add New Role");
        $("#roleModal p").first().text("Enter the role name below.");
        $("#roleForm").attr("action", "/role/add");
        $("#roleModal").addClass("hidden").removeClass("flex");
    });

    $("#roleForm").on("submit", function (e) {
        e.preventDefault();

        // Clear previous validation errors
        $(".role_name_error").text("");

        let form = $(this);
        let url = form.attr("action");

        // Check whether this is Add or Update
        let isEdit = url.includes("/role/update/");

        let button = $("#saveRoleBtn");

        button.prop("disabled", true).text("Saving...");

        $.ajax({
            url: url,
            type: isEdit ? "PUT" : "POST",
            data: form.serialize(),

            success: function (response) {
                // Close modal
                $("#roleModal").addClass("hidden").removeClass("flex");

                // Reset form
                form[0].reset();

                // Clear validation errors
                $(".role_name_error").text("");

                form.attr("action", form.data("add-url"));
                 $("#saveRoleBtn").text("Save Role");
                 $("#roleModal h2").text("Add New Role");
                 $("#roleModal p").first().text("Enter the role name below.");

                // Show success notification
                notyf.success(response.message);

                // Refresh Role DataTable (if initialized)
                allRoleTable.ajax.reload(null, false);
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
                button.prop("disabled", false).text("Save Role");
            },
        });
    });

    // Edit Role
    $(document).on("click", ".edit-role", function (e) {
        e.preventDefault();

        const id = $(this).data("id");

        $.ajax({
            type: "GET",
            url: "/role/edit/" + id,

            success: function (response) {
                // Change modal heading
                $("#roleModal h2").text("Update Role");

                $("#roleModal p")
                    .first()
                    .text("Update the role information below.");

                // Change submit button text
                $("#saveRoleBtn").text("Update Role");

                // Populate form field
                $("#role_name").val(response.name);

                // Change form action to update route
                $("#roleForm").attr("action", "/role/update/" + id);

                // Clear validation errors
                $(".role_name_error").text("");

                // Open modal
                $("#roleModal").removeClass("hidden").addClass("flex");
            },

            error: function (xhr) {
                Swal.fire("Error", "Unable to fetch role details!", "error");
            },
        });
    });

    // Delete Role
    $(document).on("click", ".delete-role", function () {
        let roleId = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to recover this role!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6b7280",
            confirmButtonText: "Yes, delete it!",
            cancelButtonText: "Cancel",
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/role/delete/${roleId}`,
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
                        allRoleTable.ajax.reload(null, false);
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
