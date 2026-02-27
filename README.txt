DEPLOYMENT INSTRUCTIONS FOR TALENT APP BACKEND

This package contains all the necessary files to deploy the Talent App backend.

STEP 1: DATABASE SETUP
1. Log in to your college server's database management tool (e.g., phpMyAdmin).
2. Create a new database named 'talent' (or use an existing one).
3. Import the file 'database.sql' located in this folder. This will create the necessary tables ('users' and 'analysis_results').

STEP 2: CONFIGURATION
1. Open the file 'config.php' in a text editor.
2. Update the following lines with your server's database credentials:
   $host = 'localhost';  // Change if your database host is different
   $db   = 'talent';     // Change if you used a different database name
   $user = 'root';       // REPLACE with your database username
   $pass = '';           // REPLACE with your database password

STEP 3: UPLOAD FILES
1. Upload all the files and folders from this zip archive to the public directory of your web server (e.g., public_html or www).
2. Ensure the 'uploads' folder has Write permissions (755 or 777) so users can upload profile pictures and videos.

STEP 4: VERIFICATION
1. Access 'test_server.php' via your browser (e.g., http://your-college-site.com/test_server.php) to verify PHP is running.
2. Access 'test_connection.php' to verify the database connection is working.

SUPPORT
If you encounter "Column not found" errors, ensure you have imported the latest 'database.sql' file.
