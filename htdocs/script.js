function savePost() {
    let username = document.getElementById("username").value;
    let fontSize = document.getElementById("fontSize").value;
    let content = document.getElementById("content").value;
    let imageInput = document.getElementById("image");
    let currentTime = new Date().toLocaleString();

    if (!username || !content) {
        alert("Please fill out all required fields!");
        return;
    }

    let newRow = document.createElement("tr");
    let timeCell = document.createElement("td");
    timeCell.textContent = currentTime;
    newRow.appendChild(timeCell);

    let userCell = document.createElement("td");
    userCell.textContent = username;
    newRow.appendChild(userCell);

    let postCell = document.createElement("td");

    if (imageInput.files.length > 0) {
        let imgElement = document.createElement("img");
        imgElement.src = URL.createObjectURL(imageInput.files[0]);
        imgElement.style.width = "100px";
        imgElement.style.height = "100px";
        imgElement.style.objectFit = "cover";
        imgElement.classList.add("mb-2", "clickable-image");
        imgElement.onclick = function() {
            let imgModal = new bootstrap.Modal(document.getElementById('imageModal'));
            document.getElementById('modalImage').src = this.src;
            imgModal.show();
        };
        postCell.appendChild(imgElement);
    }

    let formattedContent = content.replace(/\n/g, "<br>");
    let contentText = document.createElement("p");
    contentText.innerHTML = formattedContent;
    contentText.style.fontSize = fontSize + "px";
    postCell.appendChild(contentText);
    
    newRow.appendChild(postCell);

    let deleteCell = document.createElement("td");
    let deleteButton = document.createElement("button");
    deleteButton.textContent = "Delete";
    deleteButton.classList.add("btn", "btn-danger", "btn-sm");
    deleteButton.onclick = function() {
        newRow.remove();
    };
    deleteCell.appendChild(deleteButton);
    newRow.appendChild(deleteCell);

    let postTable = document.getElementById("postTable");
    postTable.insertBefore(newRow, postTable.firstChild); 

    document.getElementById("postForm").reset();

    let modal = bootstrap.Modal.getInstance(document.getElementById('postModal'));
    modal.hide();
}
