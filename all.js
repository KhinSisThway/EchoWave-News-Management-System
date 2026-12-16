document.querySelectorAll('.like-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const postId = this.getAttribute('data-post-id');
        const formData = new FormData();
        formData.append('posts_id', postId);

        fetch('like.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.liked) {
                this.querySelector('.heart').classList.add('filled');
                this.innerHTML = `<span class="heart filled">&#10084;</span> `;
            } else {
                this.querySelector('.heart').classList.remove('filled');
                this.innerHTML = `<span class="heart">&#9825;</span> `;
            }

            // Update the like count
            document.getElementById(`like-count-${postId}`).innerText = `Total Likes: ${data.total_likes}`;
        })
        .catch(error => console.error('Error:', error));
    });
});

// Toggle menu visibility on small screens
function toggleMenu() {
    const nav = document.querySelector('.topnav');
    nav.classList.toggle('active');
}

// Get the dropdown button and dropdown content
const dropdownBtn = document.querySelector('.dropbtn');
const dropdownContent = document.querySelector('.dropdown-content');

// Toggle the dropdown menu when the button is clicked
dropdownBtn.addEventListener('click', function() {
    // Toggle the visibility of the dropdown
    dropdownContent.classList.toggle('show');
});

