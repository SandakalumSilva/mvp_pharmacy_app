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
                data: "permissions",
                name: "permissions",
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

    // Select / Deselect all permissions
    $("#selectAllPermissions").on("click", function () {
        const checkboxes = $(".permission-checkbox");

        const allChecked =
            checkboxes.length > 0 &&
            checkboxes.filter(":checked").length === checkboxes.length;

        checkboxes.prop("checked", !allChecked);

        $(".select-module-permissions").prop("checked", !allChecked);

        $(this).text(allChecked ? "Select All" : "Deselect All");
    });

    $("#roleForm").on("submit", function (e) {
        e.preventDefault();

        let form = $(this);
        let url = form.attr("action");

        // Check whether this is Add or Update
        let isEdit = url.includes("/role/update/");

        let button = $("#saveRoleBtn");

        // Clear previous validation errors
        $(".role_name_error").text("");
        $(".permissions_error").text("");

        // Clear permission checkbox errors if any
        $(".permission-error").removeClass("text-red-500");

        // Disable button
        button.prop("disabled", true);

        $(".save-text").addClass("hidden");
        $(".save-loading").removeClass("hidden");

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
                $(".role_name_error, .permissions_error").text("");

                // Reset module select-all checkboxes
                $(".select-module-permissions").prop("checked", false);

                // Reset global select-all button
                $("#selectAllPermissions").text("Select All");

                // Reset form action to Add URL
                form.attr("action", form.data("add-url"));

                // Reset modal title
                $("#roleModal h2").text("Add New Role");

                $("#roleModal p")
                    .first()
                    .text("Create a role and assign permissions.");

                // Show success notification
                notyf.success(response.message);

                // Refresh Role DataTable
                allRoleTable.ajax.reload(null, false);
            },

            error: function (xhr) {
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;

                    let errorMessages = [];

                    $.each(errors, function (key, value) {
                        // Role name validation
                        if (key === "name") {
                            $(".role_name_error").text(value[0]);
                        }

                        // Permission validation
                        else if (
                            key === "permissions" ||
                            key.startsWith("permissions.")
                        ) {
                            $(".permissions_error").text(value[0]);
                        }

                        errorMessages.push(value[0]);
                    });

                    // Show validation notifications
                    errorMessages.forEach(function (message, index) {
                        setTimeout(function () {
                            notyf.error(message);
                        }, index * 1000);
                    });
                } else {
                    notyf.error(
                        xhr.responseJSON?.message ||
                            "Something went wrong. Please try again.",
                    );
                }
            },

            complete: function () {
                button.prop("disabled", false);

                $(".save-text").removeClass("hidden");
                $(".save-loading").addClass("hidden");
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
                // Set role name
                $("#role_name").val(response.name);

                // Reset all permission checkboxes
                $(".permission-checkbox").prop("checked", false);

                // Select existing permissions
                response.permissions.forEach(function (permission) {
                    $('.permission-checkbox[value="' + permission + '"]').prop(
                        "checked",
                        true,
                    );
                });

                // Set update URL
                $("#roleForm").attr("action", "/role/update/" + response.id);

                $("#roleForm").attr("data-mode", "edit");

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
