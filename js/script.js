document.addEventListener("DOMContentLoaded", () => {
    // Autocomplete for location inputs
    const setupAutocomplete = (input) => {
        let suggestionBox;
        
        // Wrap input in a relative container if not already
        if (getComputedStyle(input.parentNode).position === 'static') {
            input.parentNode.style.position = 'relative';
        }

        input.addEventListener("input", async () => {
            const query = input.value.trim();
            if (query.length > 2) {
                try {
                    // Using free OpenStreetMap Nominatim API
                    const response = await fetch(`https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(query)}&format=json&limit=5`, {
                        headers: {
                            'Accept-Language': 'en-US,en;q=0.9'
                        }
                    });
                    const suggestions = await response.json();

                    if (suggestionBox) suggestionBox.remove();
                    
                    if (suggestions.length === 0) return;

                    suggestionBox = document.createElement("ul");
                    suggestionBox.className = "autocomplete-list";
                    
                    suggestions.forEach(s => {
                        const item = document.createElement("li");
                        item.textContent = s.display_name;
                        item.onclick = () => {
                            input.value = s.display_name.split(',')[0]; // Simplify name
                            suggestionBox.remove();
                        };
                        suggestionBox.appendChild(item);
                    });

                    input.parentNode.appendChild(suggestionBox);
                } catch (e) {
                    console.error("Error fetching locations:", e);
                }
            } else if (suggestionBox) {
                suggestionBox.remove();
            }
        });

        // Close when clicking outside
        document.addEventListener('click', (e) => {
            if (e.target !== input && suggestionBox) {
                suggestionBox.remove();
            }
        });
    };

    const departureInputs = document.querySelectorAll('input[name="departure"]');
    const destinationInputs = document.querySelectorAll('input[name="destination"]');
    
    departureInputs.forEach(setupAutocomplete);
    destinationInputs.forEach(setupAutocomplete);
});
