$(document).ready(function () {
    // Open modal
    $("#openBranchModal").on("click", function () {
        $("#branchModal").removeClass("hidden").addClass("flex");
    });

    // Close modal
    function closeBranchModal() {
        $("#branchModal").addClass("hidden").removeClass("flex");
    }

    $("#closeBranchModal, #cancelBranchModal").on("click", function () {
        closeBranchModal();
    });

    $("#cancelBranchModal, #closeBranchModal").on("click", function () {
        // Reset form fields
        $("#branchForm")[0].reset();

        $(".error-text").text("");

        // Restore Add Branch action
        $("#branchForm").attr("action", "/branch/add");

        // Restore modal heading
        $("#branchModal h2").text("Add New Branch");
        

        $("#branchModal p").first().text("Enter the branch information below.");

        // Restore submit button
        $("#saveBranchBtn").prop("disabled", false).text("Save Branch");

        // Close modal
        $("#branchModal").addClass("hidden").removeClass("flex");
    });

    // Close when clicking backdrop
    $("#branchModal").on("click", function (e) {
        if (e.target === this) {
            closeBranchModal();
        }
    });

    // Close with Escape key
    $(document).on("keydown", function (e) {
        if (e.key === "Escape") {
            closeBranchModal();
        }
    });
});

$(document).ready(function () {
    const branchTable = $("#branchesTable").DataTable({
        processing: true,
        serverSide: true,

        ajax: {
            url: $("#branchesTable").data("url"),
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
                data: "city",
                name: "city",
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

    $("#branchForm").on("submit", function (e) {
        e.preventDefault();

        // Clear previous validation errors
        $(".error-text").text("");

        let form = $(this);
        let url = form.attr("action");

        // Check whether this is Add or Update
        let isEdit = url.includes("/branch/update/");

        let button = $("#saveBranchBtn");

        button
            .prop("disabled", true)
            .text(isEdit ? "Updating..." : "Saving...");

        $.ajax({
            url: url,
            type: isEdit ? "PUT" : "POST",
            data: form.serialize(),

            success: function (response) {
                // Close modal
                $("#branchModal").addClass("hidden").removeClass("flex");

                // Reset form
                form[0].reset();

                // Restore Add Branch mode
                form.attr("action", "{{ route('branch.add') }}");

                $("#branchModal h2").text("Add New Branch");

                $("#branchModal p")
                    .first()
                    .text("Enter the branch information below.");

                button.text("Save Branch");

                // Show success notification
                notyf.success(response.message);

                // Refresh DataTable
                branchTable.ajax.reload(null, false);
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
                button.prop("disabled", false).text("Save Branch");
            },
        });
    });

    // Edit Branch
    $(document).on("click", ".edit-branch", function (e) {
        e.preventDefault();

        const id = $(this).data("id");

        $.ajax({
            type: "GET",
            url: "/branch/edit/" + id,

            success: function (response) {
                // Change modal heading
                $("#branchModal h2").text("Update Branch");

                $("#branchModal p")
                    .first()
                    .text("Update the branch information below.");

                // Change submit button text
                $("#branchForm button[type='submit']").text("Update Branch");

                // Populate form fields
                $("#name").val(response.name);
                $("#code").val(response.code);
                $("#phone").val(response.phone);
                $("#email").val(response.email);
                $("#city").val(response.city);
                $("#address").val(response.address);

                // Set checkbox status
                $("#branchForm input[type='checkbox'][name='is_active']").prop(
                    "checked",
                    Boolean(response.is_active),
                );

                // Change form action to update route
                $("#branchForm").attr("action", "/branch/update/" + id);

                // Clear validation errors
                $(".error-text").text("");

                // Open modal
                $("#branchModal").removeClass("hidden").addClass("flex");
            },

            error: function (xhr) {
                Swal.fire("Error", "Unable to fetch branch details!", "error");
            },
        });
    });

    // Delete branch
    $(document).on("click", ".delete-branch", function () {
        let branchId = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to recover this branch!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6b7280",
            confirmButtonText: "Yes, delete it!",
            cancelButtonText: "Cancel",
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/branch/delete/${branchId}`,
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
                        branchTable.ajax.reload(null, false);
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
