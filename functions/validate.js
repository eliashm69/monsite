// netlify/functions/validate.js
// Ceci s'exécute sur le serveur (AWS Lambda via Netlify) et n'est pas visible par l'utilisateur.

// SIMULATION DE BASE DE DONNÉES (Pour la production, utilisez FaunaDB, MongoDB, etc.)
let COUPONS_DB = {
    "CODEPROMO10": { status: "ACTIF", remise: "10%" },
    "BIENVENUE2025": { status: "UTILISÉ", remise: "20€" }, // Statut initial: UTILISÉ
    "NOELMAGIQUE": { status: "ACTIF", remise: "Livraison offerte" },
};

// Logique pour simuler l'utilisation d'un coupon et le rendre indisponible
function updateCouponStatus(code) {
    if (COUPONS_DB[code]) {
        // En réalité: connexion à la DB et exécution de l'UPDATE
        COUPONS_DB[code].status = 'UTILISÉ';
        return true;
    }
    return false;
}


exports.handler = async (event) => {
    
    if (event.httpMethod !== 'POST' || !event.body) {
        return { statusCode: 405, body: JSON.stringify({ status: 'error', message: 'Méthode non autorisée.' }) };
    }

    try {
        const input = JSON.parse(event.body);
        const code_coupon = (input.code || '').trim().toUpperCase();
        
        const coupon = COUPONS_DB[code_coupon];

        if (!coupon) {
            return { statusCode: 200, body: JSON.stringify({ status: 'error', message: "Code inconnu ou non valide." }) };
        } 
        
        if (coupon.status === 'UTILISÉ') {
            return { statusCode: 200, body: JSON.stringify({ status: 'error', message: "Ce code coupon a déjà été utilisé." }) };
        } 
        
        // --- VALIDATION ET MISE À JOUR CRITIQUE ---
        // Le coupon est actif, on le marque comme UTILISÉ.
        updateCouponStatus(code_coupon); 

        return {
            statusCode: 200,
            body: JSON.stringify({ 
                status: 'success', 
                message: `Félicitations ! Votre remise (${coupon.remise}) a été appliquée.`,
                remise: coupon.remise
            }),
        };
        
    } catch (error) {
        // Erreur de parsing JSON ou autre erreur interne
        return { statusCode: 500, body: JSON.stringify({ status: 'error', message: `Erreur interne du serveur: ${error.message}` }) };
    }
};