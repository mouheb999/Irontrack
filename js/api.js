// api.js - Handles AJAX requests to backend PHP API endpoints for IronTrack

class IronTrackAPI {
    static async request(endpoint, method = 'GET', data = null) {
        const options = {
            method,
            headers: {
                'Accept': 'application/json',
            },
            credentials: 'include'
        };
        if (data) {
            if (data instanceof FormData) {
                options.body = data;
            } else {
                options.headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(data);
            }
        }
        const response = await fetch(endpoint, options);
        if (!response.ok) throw new Error(await response.text());
        return response.json();
    }

    // User endpoints
    static getProfile() {
        return this.request('php/api/user_api.php/profile');
    }
    static updateProfile(data) {
        return this.request('php/api/user_api.php/profile', 'POST', data);
    }

    // Workouts
    static getWorkouts() {
        return this.request('php/api/workout_api.php/list');
    }
    static logWorkout(data) {
        return this.request('php/api/workout_api.php/log', 'POST', data);
    }
    static logExercise(data) {
        return this.request('php/api/workout_api.php/log_exercise', 'POST', data);
    }
    static deleteWorkout(id) {
        return this.request(`php/api/workout_api.php/delete?id=${id}`, 'POST');
    }

    // Programs
    static getPrograms() {
        return this.request('php/api/programme_api.php/list');
    }
    static assignProgramme(data) {
        return this.request('php/api/programme_api.php/user_programmes', 'POST', data);
    }
    static getUserPrograms() {
        return this.request('php/api/programme_api.php/user_programmes');
    }

    // Goals
    static getGoals() {
        return this.request('php/api/goal_api.php/list');
    }
    static addGoal(data) {
        return this.request('php/api/goal_api.php/add', 'POST', data);
    }
    static updateGoal(data) {
        return this.request('php/api/goal_api.php/update', 'POST', data);
    }
    static deleteGoal(id) {
        return this.request(`php/api/goal_api.php/delete?id=${id}`, 'POST');
    }

    // Measurements
    static getMeasurements() {
        return this.request('php/api/measurement_api.php/list');
    }
    static addMeasurement(data) {
        return this.request('php/api/measurement_api.php/add', 'POST', data);
    }
}

window.IronTrackAPI = IronTrackAPI;
