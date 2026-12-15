# Page Map (Dokumen B)
```mermaid
flowchart TD
  index[index.php Landing] --> login[login.php]
  index --> register[register.php]
  register --> members
  login --> dashboard[dashboard.php]
  dashboard --> members[members.php]
  dashboard --> preferences[preferences.php]
  dashboard --> calculator[calculator.php]
  dashboard --> mealplan[mealplan.php]
  dashboard --> shopping[shopping.php]
  dashboard --> report[report.php]
  dashboard --> chat[chat.php]
  dashboard -->|role admin| admin[admin/index.php]
  admin --> recipes[admin/recipes.php]
  admin --> ingredients[admin/ingredients.php]
  admin --> users[admin/users.php]
```
