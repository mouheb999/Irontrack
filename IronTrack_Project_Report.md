# IronTrack Project Report

## Project Overview

IronTrack is a comprehensive workout tracking application designed to help users monitor their fitness progress, manage workout programs, and track statistics. The application features a modern, responsive user interface with a focus on usability and performance.

### Technology Stack

- **Frontend**: HTML, CSS, JavaScript
- **Backend**: PHP
- **Database**: MySQL
- **Server**: Apache (XAMPP)

## Project Structure

The IronTrack application follows a structured organization with clear separation of concerns:

### Main Directories

- **Root Directory**: Contains HTML pages and main assets
- **js/**: JavaScript files for client-side functionality
- **php/**: Server-side PHP scripts and API endpoints
- **images/**: Image assets for the application
- **uploads/**: User-uploaded content
- **css/**: Stylesheets (primarily styles.css)

### Key Files

#### HTML Pages

- **index.html**: Landing page and application entry point
- **Irontrack.html**: Main exercise browsing interface
- **exercise-detail.html**: Detailed view of individual exercises
- **log-session.html**: Interface for logging workout sessions
- **programmes.html**: Workout program management
- **statistiques.html**: User statistics and progress visualization
- **profil.html**: User profile management
- **parametres.html**: Application settings
- **login.html/register.html**: Authentication pages

#### JavaScript Files

- **api.js**: Core API client for backend communication
- **profile.js**: User profile management functionality
- **settings.js**: User settings management
- **animations.js**: UI animations and transitions
- **nav.js**: Navigation functionality

#### PHP API Endpoints

- **user_api.php**: User profile and authentication management
- **workout_api.php**: Workout session tracking and management
- **programme_api.php**: Workout program CRUD operations
- **stats_api.php**: Statistical data aggregation and reporting
- **measurement_api.php**: Body measurements tracking
- **goal_api.php**: Fitness goals management

## Core Functionality

### 1. User Authentication and Profile Management

The application provides a complete user management system with:

- User registration and authentication
- Profile customization (name, email, birthdate, avatar)
- User statistics display (total workouts, records, programs)
- Settings management (units, language, notifications, privacy)

**Key Functions:**
- `loadProfileData()`: Retrieves user profile information
- `saveProfileChanges()`: Updates user profile information
- `updateAvatar()`: Changes user profile image
- `loadUserStats()`: Retrieves user workout statistics

### 2. Exercise Management

IronTrack offers a comprehensive exercise database with:

- Categorized exercise listings
- Detailed exercise information with images
- Exercise search and filtering
- Custom exercise creation

**Key Functions:**
- `renderExerciseDetail()`: Displays detailed exercise information
- `filterExercises()`: Filters exercises by category or search term
- `loadExercises()`: Retrieves exercise data from the backend

### 3. Workout Logging

Users can log their workout sessions with:

- Exercise selection from the database
- Set, rep, and weight tracking
- Rest time monitoring
- Notes and performance indicators

**Key Functions:**
- `logWorkout()`: Records a completed workout session
- `addExerciseToWorkout()`: Adds exercises to the current workout
- `saveWorkoutData()`: Persists workout data to the database

### 4. Program Management

The application allows users to create and follow workout programs:

- Program creation with multiple workouts
- Program scheduling and calendar integration
- Progress tracking within programs
- Program sharing capabilities

**Key Functions:**
- `createProgram()`: Creates a new workout program
- `addWorkoutToProgram()`: Adds workouts to a program
- `trackProgramProgress()`: Monitors progress through a program

### 5. Statistics and Progress Tracking

IronTrack provides comprehensive statistics and visualization:

- Workout frequency and volume charts
- Performance metrics over time
- Body measurement tracking
- Goal setting and achievement monitoring

**Key Functions:**
- `generateStats()`: Aggregates workout data into statistical metrics
- `renderCharts()`: Creates visual representations of progress
- `trackMeasurements()`: Records body measurements
- `monitorGoals()`: Tracks progress toward fitness goals

## Database Schema

The application uses a relational database with the following key tables:

1. **users**: User account information and profile data
2. **workouts**: Individual workout sessions
3. **exercises**: Exercise definitions and details
4. **workout_exercises**: Junction table linking workouts and exercises
5. **programs**: Workout program definitions
6. **program_workouts**: Junction table linking programs and workouts
7. **measurements**: Body measurement tracking
8. **goals**: User fitness goals

## API Structure

The backend API follows RESTful principles with endpoints organized by resource:

### User API (user_api.php)
- `GET /`: Retrieve user profile
- `GET /stats`: Retrieve user statistics
- `GET /settings`: Retrieve user settings
- `POST /`: Update user profile
- `POST /settings`: Update user settings
- `PUT /avatar`: Update user avatar

### Workout API (workout_api.php)
- `GET /`: Retrieve workout history
- `GET /{id}`: Retrieve specific workout
- `POST /`: Create new workout
- `PUT /{id}`: Update existing workout
- `DELETE /{id}`: Delete workout

### Program API (programme_api.php)
- `GET /`: Retrieve all programs
- `GET /{id}`: Retrieve specific program
- `POST /`: Create new program
- `PUT /{id}`: Update existing program
- `DELETE /{id}`: Delete program

### Statistics API (stats_api.php)
- `GET /`: Retrieve aggregated statistics
- `GET /progress`: Retrieve progress metrics
- `GET /history`: Retrieve historical data

## Security Considerations

The application implements several security measures:

1. **Authentication**: Session-based authentication with secure password hashing
2. **Input Validation**: Server-side validation of all user inputs
3. **SQL Injection Prevention**: Prepared statements for database queries
4. **XSS Protection**: Output escaping and Content Security Policy
5. **CSRF Protection**: Token-based protection for form submissions

## Future Enhancements

Potential areas for future development include:

1. **Mobile Application**: Native mobile apps for iOS and Android
2. **Social Features**: Workout sharing and community challenges
3. **AI Recommendations**: Personalized workout recommendations
4. **Integration**: Connection with fitness wearables and health apps
5. **Advanced Analytics**: More sophisticated progress analysis

## Conclusion

IronTrack provides a comprehensive solution for fitness tracking with a clean, modern interface and robust backend functionality. The application's modular design allows for easy maintenance and future expansion, while the focus on user experience ensures accessibility for users of all fitness levels.

---

*Report generated: April 29, 2025*
