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
    $("#branchForm").on("submit", function (e) {
        e.preventDefault();

        // Clear previous validation errors
        $(".error-text").text("");

        let form = $(this);
        let url = form.attr("action");

        $("#saveBranchBtn").prop("disabled", true).text("Saving...");

        $.ajax({
            url: url,
            type: "POST",
            data: form.serialize(),

            success: function (response) {
                // Close modal
                $("#branchModal").addClass("hidden").removeClass("flex");

                // Reset form
                form[0].reset();

                // Show success notification
                notyf.success(response.message);

                // Optional: reload branch table
                // location.reload();
            },

            error: function (xhr) {
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;

                    $.each(errors, function (key, value) {
                        $("." + key + "_error").text(value[0]);

                        // Show validation error using Notyf
                        notyf.error(value[0]);
                    });
                } else {
                    notyf.error(
                        xhr.responseJSON?.message ||
                            "Something went wrong. Please try again.",
                    );
                }
            },

            complete: function () {
                $("#saveBranchBtn").prop("disabled", false).text("Save Branch");
            },
        });
    });
});
