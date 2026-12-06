let passwords = document.querySelectorAll(".password");
let message = document.querySelector("#message");
let submit = document.querySelector("#submit");

if (passwords.length === 2 && submit) {
    passwords.forEach((elem) => {
        elem.addEventListener("input", () => {
            if (passwords[0].value !== passwords[1].value) {
                message.style.color = "red";
                message.textContent = "Введённые пароли не совпадают";
                submit.setAttribute("disabled", "disabled");
            } else if (passwords[0].value === "") {
                message.textContent = "";
                submit.removeAttribute("disabled");
            } else {
                message.textContent = "Введённые пароли совпадают";
                message.style.color = "green";
                submit.removeAttribute("disabled");
            }
        });
    });
}