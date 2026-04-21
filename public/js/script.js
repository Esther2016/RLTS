document.addEventListener("DOMContentLoaded", function () {

    const buttons = document.querySelectorAll(".btn");

    buttons.forEach(btn => {
        btn.addEventListener("click", function () {
            this.innerText = "Loading...";

            setTimeout(() => {
                this.innerText = "Done ✔";
            }, 1500);
        });
    });

});