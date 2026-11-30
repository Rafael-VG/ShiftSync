export async function apiRequest(action, method = "GET", data = {}) {

    let url = "api.php?action=" + encodeURIComponent(action);

    const options = {
        method: method
    };

    if (method === "GET") {

        for (const key in data) {
            url += "&" + encodeURIComponent(key) + "=" + encodeURIComponent(data[key]);
        }
        
    } else {

        options.headers = {
            "Content-Type": "application/json"
        };

        options.body = JSON.stringify(data);
    }

    const loading = document.getElementById("loading");

    loading.hidden = false;

    try {

        const response = await fetch(url, options);
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.error || "Request failed.");
        }

        return result;

    } finally {

        loading.hidden = true;
    }
}