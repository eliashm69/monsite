document.getElementById('validateButton').addEventListener('click', async function() {
    const inputField = document.getElementById('couponInput');
    const resultMessage = document.getElementById('resultMessage');
    const couponCode = inputField.value.trim().toUpperCase();
    const validateButton = document.getElementById('validateButton');

    // Réinitialisation et gestion de l'état du bouton
    resultMessage.className = 'message';
    resultMessage.textContent = '';
    validateButton.disabled = true; 
    validateButton.textContent = 'Vérification en cours...';

    if (couponCode === "") {
        resultMessage.textContent = "Veuillez entrer un code coupon.";
        resultMessage.classList.add('error');
        validateButton.disabled = false;
        validateButton.textContent = 'Valider le Coupon';
        return;
    }

    // L'endpoint pour la Netlify Function nommée 'validate'
    const serverEndpoint = '/.netlify/functions/validate'; 

    try {
        const response = await fetch(serverEndpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ code: couponCode }) 
        });

        // La fonction renvoie toujours un statut HTTP 200 avec un corps JSON
        const data = await response.json();

        if (data.status === 'success') {
            resultMessage.textContent = data.message;
            resultMessage.classList.add('success');
            inputField.value = '';
        } else {
            resultMessage.textContent = data.message;
            resultMessage.classList.add('error');
        }

    } catch (error) {
        console.error('Erreur de communication avec la Netlify Function:', error);
        resultMessage.textContent = "Une erreur technique est survenue. Veuillez réessayer.";
        resultMessage.classList.add('error');
    } finally {
        validateButton.disabled = false;
        validateButton.textContent = 'Valider le Coupon';
    }
});