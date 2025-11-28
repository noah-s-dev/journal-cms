-- Sample data for Simple Journal with Mood Tracker
-- Run this after schema.sql

USE journal_cms;

-- Insert predefined moods
INSERT INTO moods (name, color_code, emoji, description, sort_order) VALUES
('Excellent', '#4CAF50', '😄', 'Feeling fantastic and full of energy', 1),
('Happy', '#8BC34A', '😊', 'Feeling good and positive', 2),
('Content', '#FFEB3B', '😌', 'Feeling satisfied and peaceful', 3),
('Neutral', '#FFC107', '😐', 'Feeling neither good nor bad', 4),
('Tired', '#FF9800', '😴', 'Feeling exhausted or sleepy', 5),
('Stressed', '#FF5722', '😰', 'Feeling overwhelmed or anxious', 6),
('Sad', '#9C27B0', '😢', 'Feeling down or melancholy', 7),
('Angry', '#F44336', '😠', 'Feeling frustrated or irritated', 8),
('Anxious', '#795548', '😟', 'Feeling worried or nervous', 9),
('Excited', '#E91E63', '🤩', 'Feeling thrilled and enthusiastic', 10);

-- Insert sample users (passwords are hashed version of 'password123')
INSERT INTO users (username, email, password_hash, first_name, last_name) VALUES
('demo_user', 'demo@example.com', '$2y$10$JNjHjbI9EV7I0HXZoJN/P.yaZ6T8g9ctKan9.LscQbY4ovussQEWa', 'Demo', 'User'),
('jane_doe', 'jane@example.com', '$2y$10$xSjALzZ8eAlfESUm4Wyntu2TR30qi5tDvMBv107Z0jSfFcHACGiy6', 'Jane', 'Doe'),
('john_smith', 'john@example.com', '$2y$10$4N2nef07tISXDoXa/dLiyuHClBj6fjuz1oyCksvIlulhka/nsxGEe', 'John', 'Smith');

-- Insert sample journal entries for demo_user (user_id = 1)
INSERT INTO journal_entries (user_id, title, content, mood_id, entry_date, word_count, tags) VALUES
(1, 'A Great Start to the Week', 'Today was an amazing day! I woke up feeling refreshed and ready to tackle all my goals. The weather was perfect, and I managed to complete my morning workout. I feel like I''m finally getting into a good routine with my daily habits. Looking forward to what the rest of the week brings.', 1, '2025-01-06', 52, 'motivation,workout,routine'),

(1, 'Productive Tuesday', 'Had a really productive day at work today. Finished the project I''ve been working on for weeks, and my team was really happy with the results. Feeling accomplished and satisfied with my progress. Sometimes it''s the small wins that make the biggest difference.', 2, '2025-01-07', 41, 'work,productivity,accomplishment'),

(1, 'Quiet Reflection', 'Today was a quieter day. Spent some time reading and just enjoying the peace. Sometimes it''s nice to slow down and appreciate the simple moments. Had a good conversation with a friend over coffee, which always lifts my spirits.', 3, '2025-01-08', 35, 'reflection,reading,friendship'),

(1, 'Feeling Overwhelmed', 'Work has been really stressful lately. Too many deadlines and not enough time. I know I need to find better ways to manage my stress, maybe start meditating or taking more breaks. Tomorrow is a new day, and I''ll try to approach things differently.', 6, '2025-01-05', 43, 'stress,work,deadlines'),

(1, 'Weekend Adventures', 'Went hiking with friends today! The trail was challenging but the views were absolutely worth it. There''s something about being in nature that just resets my mind and makes everything feel possible again. Grateful for good friends and beautiful places.', 1, '2025-01-04', 38, 'hiking,nature,friends,gratitude');

-- Insert sample entries for jane_doe (user_id = 2)
INSERT INTO journal_entries (user_id, title, content, mood_id, entry_date, word_count, tags) VALUES
(2, 'New Beginnings', 'Starting this journal feels like a fresh start. I want to be more mindful about tracking my thoughts and feelings. Today was a good day - nothing extraordinary, but I felt content and at peace with where I am in life.', 3, '2025-01-08', 40, 'new_start,mindfulness,contentment'),

(2, 'Creative Flow', 'Spent the entire afternoon painting today. Lost track of time completely - that''s when I know I''m in my element. Art has always been my escape and my way of processing emotions. Feeling inspired and excited about my next project.', 10, '2025-01-07', 36, 'art,creativity,inspiration,flow');

-- Insert sample entries for john_smith (user_id = 3)
INSERT INTO journal_entries (user_id, title, content, mood_id, entry_date, word_count, tags) VALUES
(3, 'Monday Blues', 'Mondays are always tough for me. Struggled to get motivated today and felt like I was just going through the motions. Need to find ways to make the start of the week more energizing. Maybe I should plan something fun for Sunday evenings.', 7, '2025-01-06', 42, 'monday,motivation,planning'),

(3, 'Small Victories', 'Today I managed to stick to my exercise routine and eat healthy meals. These might seem like small things, but they feel like big wins for me right now. Building better habits one day at a time.', 2, '2025-01-08', 32, 'exercise,health,habits,progress');

