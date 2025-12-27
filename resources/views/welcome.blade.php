<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chunked File Upload</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        #progressBar { width: 100%; background: #ccc; margin-top: 10px; }
        #progress { width: 0%; height: 20px; background: green; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; display: none; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f4f4f4; }
    </style>
</head>
<body>

    <h2>Upload Large Files (1MB - 5GB)</h2>

    <input type="file" id="fileInput" multiple />
    <button id="uploadBtn">Upload</button>

    <div id="progressBar">
        <div id="progress"></div>
    </div>
    <p id="progressText">0%</p>

    <h3 id="errorTitle" style="display: none;">Failed Uploads</h3>
    <table id="errorTable">
        <thead>
            <tr>
                <th>File Name</th>
                <th>Reason</th>
            </tr>
        </thead>
        <tbody id="errorList"></tbody>
    </table>

    <script>
        $(document).ready(function () {
            $("#uploadBtn").click(function () {
                let files = $("#fileInput")[0].files;
                if (files.length === 0) {
                    alert("Please select a file!");
                    return;
                }

                // Reset error table
                $("#errorList").empty();
                $("#errorTable, #errorTitle").hide();

                for (let i = 0; i < files.length; i++) {
                    uploadFile(files[i]);
                }
            });
        });

        function uploadFile(file) {
            let chunkSize = 1 * 1024 * 1024; // 1MB per chunk
            let totalChunks = Math.ceil(file.size / chunkSize);
            let currentChunk = 0;

            function sendChunk() {
                let start = currentChunk * chunkSize;
                let end = Math.min(start + chunkSize, file.size);
                let chunk = file.slice(start, end);

                let formData = new FormData();
                formData.append("file", chunk, file.name); // Send original name
                formData.append("is_last", currentChunk + 1 === totalChunks ? "true" : "false");

                $.ajax({
                    url: "{{ route('upload.video') }}",
                    type: "POST",
                    data: formData,
                    contentType: false,
                    processData: false,
                    headers: { "X-CSRF-TOKEN": "{{ csrf_token() }}" },
                    success: function (response) {
                        if (response.status === "success" || response.status === "final") {
                            currentChunk++;
                            let progress = ((currentChunk / totalChunks) * 100).toFixed(2);
                            $("#progress").css("width", progress + "%");
                            $("#progressText").text(progress + "%");

                            if (currentChunk < totalChunks) {
                                sendChunk();
                            } else {
                                // alert("Upload Complete: " + response.data);
                            }
                        } else {
                            addErrorToTable(file.name, "Server error");
                        }
                    },
                    error: function (xhr, status, error) {
                        addErrorToTable(file.name, error || "Unknown error");
                    },
                });
            }

            sendChunk();
        }

        function addErrorToTable(fileName, reason) {
            $("#errorList").append(`
                <tr>
                    <td>${fileName}</td>
                    <td>${reason}</td>
                </tr>
            `);

            // Show the error table if there are errors
            $("#errorTable, #errorTitle").show();
        }
    </script>

</body>
</html>
