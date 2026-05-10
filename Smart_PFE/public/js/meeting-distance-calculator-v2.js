/**
 * Meeting Distance Calculator
 * Calcule la distance et le temps de trajet entre l'utilisateur et le lieu du meeting
 * Utilise OpenStreetMap (GRATUIT - pas de clé API nécessaire)
 */

class MeetingDistanceCalculator {
    constructor() {
        this.userPosition = null;
    }

    /**
     * ÉTAPE 1: Récupère la position actuelle de l'utilisateur via GPS/navigateur
     * @returns {Promise<{lat: number, lng: number}>}
     */
    async getUserLocation() {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                reject(new Error('Geolocation is not supported by your browser'));
                return;
            }

            // Options de géolocalisation
            const options = {
                enableHighAccuracy: true, // Utilise le GPS si disponible
                timeout: 15000,           // Timeout après 15 secondes (augmenté)
                maximumAge: 300000        // Cache de 5 minutes pour éviter les demandes répétées
            };

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    this.userPosition = {
                        lat: position.coords.latitude,
                        lng: position.coords.longitude
                    };
                    console.log('✅ Position utilisateur récupérée:', this.userPosition);
                    resolve(this.userPosition);
                },
                (error) => {
                    let errorMessage = '';
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMessage = 'Please allow location access in your browser settings';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMessage = 'Location information is unavailable';
                            break;
                        case error.TIMEOUT:
                            errorMessage = 'Location request timed out. Please try again';
                            break;
                        default:
                            errorMessage = 'An unknown error occurred';
                    }
                    console.error('❌ Erreur géolocalisation:', errorMessage);
                    reject(new Error(errorMessage));
                },
                options
            );
        });
    }

    /**
     * Fonction utilitaire pour retry une requête en cas d'échec
     */
    async fetchWithRetry(url, options = {}, maxRetries = 3) {
        for (let i = 0; i < maxRetries; i++) {
            try {
                console.log(`🔄 Tentative ${i + 1}/${maxRetries} pour: ${url}`);
                const response = await fetch(url, {
                    ...options,
                    signal: AbortSignal.timeout(10000) // Timeout de 10 secondes
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                return response;
            } catch (error) {
                console.warn(`⚠️ Tentative ${i + 1} échouée:`, error.message);
                
                if (i === maxRetries - 1) {
                    throw error;
                }
                
                // Attendre avant de réessayer (backoff exponentiel)
                await new Promise(resolve => setTimeout(resolve, 1000 * (i + 1)));
            }
        }
    }

    /**
     * ÉTAPE 2: Convertit une adresse en coordonnées (latitude, longitude)
     * Utilise OpenStreetMap Nominatim (GRATUIT, pas de clé API!)
     * @param {string} address - Adresse du meeting
     * @returns {Promise<{lat: number, lng: number, formattedAddress: string}>}
     */
    async geocodeAddress(address) {
        const url = `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}&limit=1`;

        try {
            const response = await this.fetchWithRetry(url, {
                headers: {
                    'User-Agent': 'Smart-PFE-Distance-Calculator'
                }
            });
            const data = await response.json();

            if (data && data.length > 0) {
                const location = data[0];
                const formattedAddress = location.display_name;
                
                console.log('✅ Adresse géocodée (OpenStreetMap):', formattedAddress);
                
                return {
                    lat: parseFloat(location.lat),
                    lng: parseFloat(location.lon),
                    formattedAddress: formattedAddress
                };
            } else {
                throw new Error('Address not found. Please check the meeting address');
            }
        } catch (error) {
            console.error('❌ Erreur geocoding:', error);
            throw new Error('Failed to find address. Please check the meeting location');
        }
    }

    /**
     * ÉTAPE 3 - OPTION 1: Calcule la distance à vol d'oiseau (formule Haversine)
     * @param {object} point1 - {lat, lng}
     * @param {object} point2 - {lat, lng}
     * @returns {number} Distance en kilomètres
     */
    calculateHaversineDistance(point1, point2) {
        const R = 6371; // Rayon de la Terre en km

        // Conversion des degrés en radians
        const lat1Rad = this.toRadians(point1.lat);
        const lat2Rad = this.toRadians(point2.lat);
        const deltaLatRad = this.toRadians(point2.lat - point1.lat);
        const deltaLngRad = this.toRadians(point2.lng - point1.lng);

        // Formule Haversine
        const a = Math.sin(deltaLatRad / 2) * Math.sin(deltaLatRad / 2) +
                  Math.cos(lat1Rad) * Math.cos(lat2Rad) *
                  Math.sin(deltaLngRad / 2) * Math.sin(deltaLngRad / 2);
        
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        const distance = R * c;

        console.log(`📏 Distance à vol d'oiseau: ${distance.toFixed(2)} km`);
        return distance;
    }

    /**
     * Convertit des degrés en radians
     */
    toRadians(degrees) {
        return degrees * (Math.PI / 180);
    }

    /**
     * ÉTAPE 3 - OPTION 2: Calcule la distance et le temps avec OSRM (OpenStreetMap)
     * GRATUIT - Pas de clé API nécessaire!
     * @param {object} origin - {lat, lng}
     * @param {object} destination - {lat, lng}
     * @param {string} mode - 'driving' ou 'walking'
     * @returns {Promise<object>} {distance: string, duration: string, distanceValue: number, durationValue: number}
     */
    async calculateDistanceMatrix(origin, destination, mode = 'driving') {
        // Choisir le profil OSRM: 'foot' pour marche, 'car' pour voiture
        const osrmProfile = mode === 'walking' ? 'foot' : 'car';
        const url = `https://router.project-osrm.org/route/v1/${osrmProfile}/${origin.lng},${origin.lat};${destination.lng},${destination.lat}?overview=false`;

        console.log(`🔍 Calcul OSRM pour mode: ${mode} (profil: ${osrmProfile})`);

        try {
            const response = await this.fetchWithRetry(url);
            const data = await response.json();

            if (data.code === 'Ok' && data.routes && data.routes.length > 0) {
                const route = data.routes[0];
                const distanceKm = route.distance / 1000; // mètres → km
                let durationMin = Math.round(route.duration / 60); // secondes → minutes
                
                // CORRECTION: Recalculer avec vitesses réalistes
                // - Voiture en ville: 35 km/h
                // - Marche: 5 km/h
                if (mode === 'walking') {
                    const walkingSpeed = 5; // km/h
                    durationMin = Math.round((distanceKm / walkingSpeed) * 60);
                } else if (mode === 'driving') {
                    const drivingSpeed = 35; // km/h
                    const calculatedDuration = Math.round((distanceKm / drivingSpeed) * 60);
                    durationMin = Math.min(durationMin, calculatedDuration);
                }

                console.log(`✅ ${mode}: ${distanceKm.toFixed(1)} km - ${durationMin} mins`);

                return {
                    distance: `${distanceKm.toFixed(1)} km`,
                    duration: durationMin < 60 ? `${durationMin} mins` : `${Math.floor(durationMin/60)}h ${durationMin%60}mins`,
                    distanceValue: route.distance, // en mètres
                    durationValue: durationMin * 60 // en secondes
                };
            } else {
                throw new Error(`OSRM error: ${data.code}`);
            }
        } catch (error) {
            console.error('❌ Erreur Distance Matrix:', error);
            throw error;
        }
    }

    /**
     * ÉTAPE 4: Affiche les résultats à l'utilisateur
     * @param {string} containerId - ID du conteneur HTML
     * @param {object} results - Résultats du calcul
     */
    displayResults(containerId, results) {
        const container = document.getElementById(containerId);
        if (!container) {
            console.error('Container not found:', containerId);
            return;
        }

        let html = '<div class="distance-results" style="background: rgba(255,255,255,0.1); padding: 15px; border-radius: 10px; backdrop-filter: blur(10px); border: 1px solid rgba(245,164,37,0.3);">';
        
        // Distance à vol d'oiseau
        if (results.straightLineDistance) {
            html += `
                <div style="background: linear-gradient(135deg, rgba(161,44,47,0.2), rgba(245,164,37,0.2)); padding: 12px; border-radius: 8px; margin-bottom: 10px; border-left: 3px solid #f5a425; display: flex; align-items: center; gap: 10px;">
                    <div style="width: 35px; height: 35px; background: linear-gradient(135deg, #a12c2f, #f5a425); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0;">
                        📏
                    </div>
                    <div style="flex: 1;">
                        <div style="font-weight: 600; color: #f5a425; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;">
                            Straight Line
                        </div>
                        <div style="font-size: 20px; font-weight: 700; color: white;">
                            ${results.straightLineDistance.toFixed(2)} km
                        </div>
                    </div>
                </div>
            `;
        }

        // Distance en voiture
        if (results.driving) {
            html += `
                <div style="background: rgba(161,44,47,0.15); padding: 10px; border-radius: 8px; margin-bottom: 8px; border-left: 3px solid #a12c2f; display: flex; align-items: center; gap: 10px;">
                    <div style="width: 32px; height: 32px; background: #a12c2f; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0;">
                        🚗
                    </div>
                    <div style="flex: 1;">
                        <div style="font-weight: 600; color: white; font-size: 13px; margin-bottom: 3px;">
                            By Car
                        </div>
                        <div style="display: flex; gap: 15px; font-size: 12px;">
                            <div>
                                <span style="color: white; font-weight: 600;">${results.driving.duration}</span>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        // Distance à pied
        if (results.walking) {
            html += `
                <div style="background: rgba(245,164,37,0.15); padding: 10px; border-radius: 8px; margin-bottom: 10px; border-left: 3px solid #f5a425; display: flex; align-items: center; gap: 10px;">
                    <div style="width: 32px; height: 32px; background: #f5a425; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0;">
                        🚶
                    </div>
                    <div style="flex: 1;">
                        <div style="font-weight: 600; color: white; font-size: 13px; margin-bottom: 3px;">
                            Walking
                        </div>
                        <div style="display: flex; gap: 15px; font-size: 12px;">
                            <div>
                                <span style="color: white; font-weight: 600;">${results.walking.duration}</span>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        // Bouton pour ouvrir OpenStreetMap
        if (results.meetingLocation) {
            const osmUrl = `https://www.openstreetmap.org/directions?from=${this.userPosition.lat},${this.userPosition.lng}&to=${results.meetingLocation.lat},${results.meetingLocation.lng}&engine=fossgis_osrm_car`;
            html += `
                <div style="margin-top: 12px; text-align: center;">
                    <a href="${osmUrl}" target="_blank" 
                       style="display: inline-block; padding: 8px 20px; background: linear-gradient(135deg, #a12c2f, #f5a425); color: white; text-decoration: none; border-radius: 20px; font-weight: 600; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; box-shadow: 0 3px 10px rgba(161,44,47,0.4); transition: all 0.3s;"
                       onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 5px 15px rgba(161,44,47,0.6)';"
                       onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 3px 10px rgba(161,44,47,0.4)';">
                        🗺️ Open Route
                    </a>
                </div>
            `;
        }

        html += '</div>';
        container.innerHTML = html;
    }

    /**
     * FONCTION PRINCIPALE: Calcule tout et affiche les résultats
     * @param {string} meetingAddress - Adresse du meeting
     * @param {string} displayContainerId - ID du conteneur pour afficher les résultats
     * @param {array} modes - Modes de transport à calculer ['driving', 'walking', 'bicycling']
     */
    async calculateAndDisplay(meetingAddress, displayContainerId, modes = ['driving', 'walking']) {
        try {
            // Afficher un loader
            const container = document.getElementById(displayContainerId);
            if (container) {
                container.innerHTML = `
                    <div style="text-align: center; padding: 20px; background: rgba(255,255,255,0.1); border-radius: 10px; backdrop-filter: blur(10px);">
                        <div style="width: 40px; height: 40px; border: 3px solid rgba(245,164,37,0.3); border-top: 3px solid #f5a425; border-radius: 50%; margin: 0 auto 12px; animation: spin 1s linear infinite;"></div>
                        <style>@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }</style>
                        <p style="color: white; font-weight: 600; font-size: 13px; margin: 0;">Calculating...</p>
                    </div>
                `;
            }

            // Étape 1: Récupérer la position de l'utilisateur
            console.log('🔍 Étape 1: Récupération de la position utilisateur...');
            await this.getUserLocation();

            // Étape 2: Géocoder l'adresse du meeting
            console.log('🔍 Étape 2: Géocodage de l\'adresse du meeting...');
            const meetingLocation = await this.geocodeAddress(meetingAddress);

            // Étape 3: Calculer la distance à vol d'oiseau
            console.log('🔍 Étape 3: Calcul de la distance à vol d\'oiseau...');
            const straightLineDistance = this.calculateHaversineDistance(
                this.userPosition,
                meetingLocation
            );

            // Étape 4: Calculer les distances avec différents modes de transport
            console.log('🔍 Étape 4: Calcul des distances avec OSRM (OpenStreetMap)...');
            const results = {
                straightLineDistance: straightLineDistance,
                meetingLocation: meetingLocation
            };

            for (const mode of modes) {
                try {
                    results[mode] = await this.calculateDistanceMatrix(
                        this.userPosition,
                        meetingLocation,
                        mode
                    );
                } catch (error) {
                    console.warn(`⚠️ Impossible de calculer pour le mode ${mode}:`, error);
                }
            }

            // Étape 5: Afficher les résultats
            console.log('🔍 Étape 5: Affichage des résultats...');
            this.displayResults(displayContainerId, results);

            return results;

        } catch (error) {
            console.error('❌ Erreur lors du calcul:', error);
            const container = document.getElementById(displayContainerId);
            if (container) {
                container.innerHTML = `
                    <div style="background: linear-gradient(135deg, rgba(161,44,47,0.2), rgba(245,164,37,0.1)); border: 1px solid #a12c2f; color: white; padding: 15px; border-radius: 10px; backdrop-filter: blur(10px);">
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                            <div style="width: 35px; height: 35px; background: #a12c2f; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0;">
                                ⚠️
                            </div>
                            <div>
                                <div style="font-weight: 700; font-size: 14px; color: white;">
                                    Error
                                </div>
                                <div style="color: #f5a425; font-size: 11px; font-weight: 600;">
                                    ${error.message}
                                </div>
                            </div>
                        </div>
                        <div style="background: rgba(255,255,255,0.1); padding: 10px; border-radius: 8px; border-left: 3px solid #f5a425;">
                            <div style="font-size: 11px; line-height: 1.5; color: rgba(255,255,255,0.9);">
                                Please allow location access and check the meeting address.
                            </div>
                        </div>
                    </div>
                `;
            }
            throw error;
        }
    }
}
