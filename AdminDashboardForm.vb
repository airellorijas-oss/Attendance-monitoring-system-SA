Imports System.Drawing.Printing
Imports MySql.Data.MySqlClient

Public Class AdminDashboardForm
    Private drag As Boolean = False
    Private startPoint As Point

    Private Sub AdminDashboardForm_Load(sender As Object, e As EventArgs) Handles MyBase.Load
        ' Maximize the form
        Me.WindowState = FormWindowState.Maximized

        ' Center and size content when form resizes
        AddHandler Me.Resize, AddressOf CenterContent

        lblAdminName.Text = If(String.IsNullOrEmpty(GlobalUser.FullName), "Administrator", GlobalUser.FullName)

        ' Sidebar Menu Hover Effects
        ConfigureMenuButtons()

        ' Close button handlers
        AddHandler btnClose.Click, Sub(s, ev)
                                       If MessageBox.Show("Are you sure you want to exit the system?", "Confirm Exit", MessageBoxButtons.YesNo, MessageBoxIcon.Question) = DialogResult.Yes Then
                                           Application.Exit()
                                       End If
                                   End Sub
        AddHandler btnClose.MouseEnter, Sub(s, ev)
                                            btnClose.BackColor = Color.FromArgb(231, 76, 60)
                                            btnClose.ForeColor = Color.White
                                        End Sub
        AddHandler btnClose.MouseLeave, Sub(s, ev)
                                            btnClose.BackColor = Color.Transparent
                                            btnClose.ForeColor = Color.FromArgb(160, 160, 184)
                                        End Sub

        ' Window Dragging support
        ConfigureWindowDragging()

        ' Initialize with Pending Approvals panel
        ShowPendingPanel()
        SetActiveMenu(btnMenuPending)
        CenterContent(Nothing, Nothing)
    End Sub

    ' ==================== UI SETUP & EVENTS ====================
    Private Sub ConfigureMenuButtons()
        Dim standardMenus = {btnMenuPending, btnMenuManageSA, btnMenuManageAdmin, btnMenuAttendance, btnMenuDTR}
        For Each btn In standardMenus
            AddHandler btn.MouseEnter, Sub(s, ev) If btn.BackColor <> Color.FromArgb(241, 196, 15) Then btn.BackColor = Color.FromArgb(35, 35, 55)
            AddHandler btn.MouseLeave, Sub(s, ev) If btn.BackColor <> Color.FromArgb(241, 196, 15) Then btn.BackColor = Color.Transparent
        Next

        AddHandler btnMenuClockIn.MouseEnter, Sub(s, ev)
                                                  btnMenuClockIn.BackColor = Color.FromArgb(0, 184, 148)
                                                  btnMenuClockIn.ForeColor = Color.White
                                              End Sub
        AddHandler btnMenuClockIn.MouseLeave, Sub(s, ev)
                                                  btnMenuClockIn.BackColor = Color.Transparent
                                                  btnMenuClockIn.ForeColor = Color.FromArgb(0, 184, 148)
                                              End Sub

        AddHandler btnMenuLogout.MouseEnter, Sub(s, ev)
                                                 btnMenuLogout.BackColor = Color.FromArgb(231, 76, 60)
                                                 btnMenuLogout.ForeColor = Color.White
                                             End Sub
        AddHandler btnMenuLogout.MouseLeave, Sub(s, ev)
                                                 btnMenuLogout.BackColor = Color.FromArgb(35, 25, 25)
                                                 btnMenuLogout.ForeColor = Color.FromArgb(255, 118, 117)
                                             End Sub
    End Sub

    Private Sub ConfigureWindowDragging()
        AddHandler Me.MouseDown, Sub(s, ev)
                                     If ev.Button = MouseButtons.Left Then
                                         drag = True
                                         startPoint = New Point(ev.X, ev.Y)
                                     End If
                                 End Sub
        AddHandler Me.MouseMove, Sub(s, ev)
                                     If drag Then
                                         Dim p = PointToScreen(ev.Location)
                                         Me.Location = New Point(p.X - startPoint.X, p.Y - startPoint.Y)
                                     End If
                                 End Sub
        AddHandler Me.MouseUp, Sub(s, ev) drag = False

        If pnlSidebar IsNot Nothing Then
            AddHandler pnlSidebar.MouseDown, Sub(s, ev)
                                                 If ev.Button = MouseButtons.Left Then
                                                     drag = True
                                                     startPoint = New Point(ev.X + pnlSidebar.Left, ev.Y + pnlSidebar.Top)
                                                 End If
                                             End Sub
            AddHandler pnlSidebar.MouseMove, Sub(s, ev)
                                                 If drag Then
                                                     Dim p = PointToScreen(ev.Location)
                                                     Me.Location = New Point(p.X - startPoint.X, p.Y - startPoint.Y)
                                                 End If
                                             End Sub
            AddHandler pnlSidebar.MouseUp, Sub(s, ev) drag = False
        End If
    End Sub

    Private Sub CenterContent(sender As Object, e As EventArgs)
        If pnlContent IsNot Nothing AndAlso pnlSidebar IsNot Nothing Then
            pnlContent.Left = pnlSidebar.Right
            pnlContent.Width = Math.Max(600, Me.ClientSize.Width - pnlSidebar.Width)
            pnlContent.Height = Me.ClientSize.Height
        End If

        If btnClose IsNot Nothing Then
            btnClose.Left = Me.ClientSize.Width - btnClose.Width
        End If
    End Sub

    Private Sub dgv_DataError(sender As Object, e As DataGridViewDataErrorEventArgs)
        e.ThrowException = False
    End Sub

    Private Sub SetActiveMenu(activeBtn As Button)
        For Each btn In {btnMenuPending, btnMenuManageSA, btnMenuManageAdmin, btnMenuAttendance, btnMenuDTR}
            btn.BackColor = Color.Transparent
            btn.ForeColor = Color.FromArgb(180, 180, 200)
        Next
        activeBtn.BackColor = Color.FromArgb(241, 196, 15)
        activeBtn.ForeColor = Color.FromArgb(15, 15, 26)
    End Sub

    Private Sub GoToClockForm()
        GlobalUser.UserID = 0 : GlobalUser.Username = "" : GlobalUser.FullName = "" : GlobalUser.Role = ""
        Dim cf As New ClockForm()
        cf.Show()
        Me.Close()
    End Sub

    Private Sub Logout()
        If MessageBox.Show("Log out of administrator dashboard?", "Confirm Logout", MessageBoxButtons.YesNo, MessageBoxIcon.Question) = DialogResult.Yes Then
            GlobalUser.UserID = 0 : GlobalUser.Username = "" : GlobalUser.FullName = "" : GlobalUser.Role = ""
            Dim cf As New ClockForm()
            cf.Show()
            Me.Close()
        End If
    End Sub

    Private Function CalculateHours(clockIn As Object, clockOut As Object) As String
        If IsDBNull(clockIn) OrElse IsDBNull(clockOut) OrElse clockOut Is Nothing Then Return "--:--"
        Dim tIn As DateTime, tOut As DateTime
        If DateTime.TryParse(clockIn.ToString(), tIn) AndAlso DateTime.TryParse(clockOut.ToString(), tOut) Then
            Dim span = tOut - tIn
            If span.TotalMinutes < 0 Then span = span.Add(TimeSpan.FromDays(1))
            Return span.Hours.ToString("00") & ":" & span.Minutes.ToString("00")
        End If
        Return "--:--"
    End Function

    ' ==================== 1. PENDING APPROVALS ====================
    Private Sub btnMenuPending_Click(sender As Object, e As EventArgs) Handles btnMenuPending.Click
        ShowPendingPanel()
        SetActiveMenu(btnMenuPending)
    End Sub

    Private Sub ShowPendingPanel()
        pnlContent.Controls.Clear()
        Dim header = New Label() With {.Text = "⏳  Pending Approvals", .Font = New Font("Segoe UI", 22, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(1100, 45), .Location = New Point(40, 25)}
        pnlContent.Controls.Add(header)
        pnlContent.Controls.Add(New Label() With {.Text = "Review and approve or reject Student Assistant registrations", .Font = New Font("Segoe UI", 10), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(1100, 25), .Location = New Point(40, 75)})

        Dim lblCount = New Label() With {.Text = "Loading...", .Font = New Font("Segoe UI", 11, FontStyle.Bold), .ForeColor = Color.FromArgb(241, 196, 15), .Size = New Size(1100, 25), .Location = New Point(40, 105)}
        pnlContent.Controls.Add(lblCount)

        Dim scrollPnl = New Panel() With {.Size = New Size(1100, pnlContent.Height - 170), .Location = New Point(40, 140), .BackColor = Color.FromArgb(15, 15, 26), .AutoScroll = True, .Anchor = AnchorStyles.Top Or AnchorStyles.Bottom Or AnchorStyles.Left Or AnchorStyles.Right}
        pnlContent.Controls.Add(scrollPnl)

        LoadPendingUsers(scrollPnl, lblCount)
    End Sub

    Private Sub LoadPendingUsers(scrollPanel As Panel, lblCount As Label)
        scrollPanel.Controls.Clear()
        Try
            Dim sql = "SELECT user_id, username, full_name, email, role, created_at FROM users WHERE status='pending' ORDER BY created_at DESC"
            Dim dt = DbHelper.ExecuteDataTable(sql)

            lblCount.Text = "Pending Registrations: " & dt.Rows.Count.ToString()
            If dt.Rows.Count = 0 Then
                scrollPanel.Controls.Add(New Label() With {.Text = "✅ No pending approvals at this time.", .Font = New Font("Segoe UI", 14), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(1000, 50), .Location = New Point(50, 80), .TextAlign = ContentAlignment.MiddleCenter})
            Else
                Dim yPos = 10
                For Each r In dt.Rows
                    Dim regDateStr = "Unknown"
                    If Not IsDBNull(r("created_at")) Then
                        regDateStr = Convert.ToDateTime(r("created_at")).ToString("MMM dd, yyyy")
                    End If
                    Dim card = CreatePendingCard(Convert.ToInt32(r("user_id")), r("username").ToString(), r("full_name").ToString(), r("email").ToString(), r("role").ToString(), regDateStr)
                    card.Location = New Point(10, yPos)
                    scrollPanel.Controls.Add(card)
                    yPos += 155
                Next
            End If
        Catch ex As Exception
            lblCount.Text = "Error connecting to database: " & ex.Message
            lblCount.ForeColor = Color.FromArgb(255, 118, 117)
        End Try
    End Sub

    Private Function CreatePendingCard(uid As Integer, uname As String, fname As String, email As String, role As String, regDate As String) As Panel
        Dim card = New Panel() With {.Size = New Size(1050, 140), .BackColor = Color.FromArgb(26, 26, 46)}
        AddHandler card.Paint, Sub(s, ev) ev.Graphics.DrawRectangle(New Pen(Color.FromArgb(45, 45, 69), 1), 0, 0, 1049, 139)

        card.Controls.Add(New Label() With {.Text = If(role.ToLower() = "admin", "🛡️", "👤"), .Font = New Font("Segoe UI", 26), .Size = New Size(60, 140), .Location = New Point(20, 0), .TextAlign = ContentAlignment.MiddleCenter})
        card.Controls.Add(New Label() With {.Text = fname, .Font = New Font("Segoe UI", 13, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(400, 26), .Location = New Point(90, 18)})
        card.Controls.Add(New Label() With {.Text = "👤 " & uname & " | Role: " & role.ToUpper(), .Font = New Font("Segoe UI", 9.5), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(400, 22), .Location = New Point(90, 48)})
        card.Controls.Add(New Label() With {.Text = "📧 " & email, .Font = New Font("Segoe UI", 9.5), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(400, 22), .Location = New Point(90, 74)})
        card.Controls.Add(New Label() With {.Text = "📅 Registered: " & regDate, .Font = New Font("Segoe UI", 9), .ForeColor = Color.FromArgb(120, 120, 140), .Size = New Size(250, 20), .Location = New Point(90, 102)})

        Dim btnA = New Button() With {.Text = "✅  Approve", .Font = New Font("Segoe UI", 10, FontStyle.Bold), .Size = New Size(140, 40), .Location = New Point(730, 50), .BackColor = Color.FromArgb(0, 184, 148), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        btnA.FlatAppearance.BorderSize = 0
        card.Controls.Add(btnA)
        AddHandler btnA.Click, Sub(s, ev) ApproveUser(uid, fname)

        Dim btnR = New Button() With {.Text = "❌  Reject", .Font = New Font("Segoe UI", 10, FontStyle.Bold), .Size = New Size(140, 40), .Location = New Point(885, 50), .BackColor = Color.FromArgb(231, 76, 60), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        btnR.FlatAppearance.BorderSize = 0
        card.Controls.Add(btnR)
        AddHandler btnR.Click, Sub(s, ev) RejectUser(uid, fname)

        Return card
    End Function

    Private Sub ApproveUser(uid As Integer, fname As String)
        If MessageBox.Show("Approve registration for '" & fname & "'?", "Confirm Approval", MessageBoxButtons.YesNo, MessageBoxIcon.Question) = DialogResult.Yes Then
            Try
                Dim p As New Dictionary(Of String, Object) From {{"@aid", GlobalUser.UserID}, {"@uid", uid}}
                DbHelper.ExecuteNonQuery("UPDATE users SET status='approved', approved_at=NOW(), approved_by=@aid WHERE user_id=@uid", p)
                ShowPendingPanel()
            Catch ex As Exception
                MessageBox.Show("Error approving user: " & ex.Message, "Database Error", MessageBoxButtons.OK, MessageBoxIcon.Error)
            End Try
        End If
    End Sub

    Private Sub RejectUser(uid As Integer, fname As String)
        If MessageBox.Show("Reject registration for '" & fname & "'?", "Confirm Rejection", MessageBoxButtons.YesNo, MessageBoxIcon.Warning) = DialogResult.Yes Then
            Try
                Dim p As New Dictionary(Of String, Object) From {{"@aid", GlobalUser.UserID}, {"@uid", uid}}
                DbHelper.ExecuteNonQuery("UPDATE users SET status='rejected', approved_at=NOW(), approved_by=@aid WHERE user_id=@uid", p)
                ShowPendingPanel()
            Catch ex As Exception
                MessageBox.Show("Error rejecting user: " & ex.Message, "Database Error", MessageBoxButtons.OK, MessageBoxIcon.Error)
            End Try
        End If
    End Sub

    ' ==================== 2. MANAGE SAs ====================
    Private Sub btnMenuManageSA_Click(sender As Object, e As EventArgs) Handles btnMenuManageSA.Click
        ShowManageSAPanel()
        SetActiveMenu(btnMenuManageSA)
    End Sub

    Private Sub ShowManageSAPanel()
        pnlContent.Controls.Clear()
        pnlContent.Controls.Add(New Label() With {.Text = "👥  Manage Student Assistants", .Font = New Font("Segoe UI", 22, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(1100, 45), .Location = New Point(40, 25)})

        Dim txtSearch = New TextBox() With {.Font = New Font("Segoe UI", 11), .Size = New Size(280, 36), .Location = New Point(40, 85), .BorderStyle = BorderStyle.FixedSingle, .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.FromArgb(160, 160, 184), .Text = "Search SA..."}
        AddHandler txtSearch.GotFocus, Sub(s, ev) If txtSearch.Text = "Search SA..." Then txtSearch.Text = "" : txtSearch.ForeColor = Color.White
        AddHandler txtSearch.LostFocus, Sub(s, ev) If String.IsNullOrWhiteSpace(txtSearch.Text) Then txtSearch.Text = "Search SA..." : txtSearch.ForeColor = Color.FromArgb(160, 160, 184)
        pnlContent.Controls.Add(txtSearch)

        Dim btnSearch = New Button() With {.Text = "🔍 Search", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .Size = New Size(90, 36), .Location = New Point(330, 85), .BackColor = Color.FromArgb(0, 184, 148), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        btnSearch.FlatAppearance.BorderSize = 0 : pnlContent.Controls.Add(btnSearch)

        Dim btnReset = New Button() With {.Text = "🔑 Reset PW", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .Size = New Size(120, 36), .Location = New Point(430, 85), .BackColor = Color.FromArgb(241, 196, 15), .ForeColor = Color.FromArgb(15, 15, 26), .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        btnReset.FlatAppearance.BorderSize = 0 : pnlContent.Controls.Add(btnReset)

        Dim btnEdit = New Button() With {.Text = "✏️ Edit", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .Size = New Size(90, 36), .Location = Point.Add(New Point(560, 85), New Size(0, 0)), .BackColor = Color.FromArgb(52, 152, 219), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        btnEdit.FlatAppearance.BorderSize = 0 : pnlContent.Controls.Add(btnEdit)

        Dim btnTerm = New Button() With {.Text = "🚫 Terminate", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .Size = New Size(120, 36), .Location = New Point(660, 85), .BackColor = Color.FromArgb(192, 57, 43), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        btnTerm.FlatAppearance.BorderSize = 0 : pnlContent.Controls.Add(btnTerm)

        Dim dgv = New DataGridView() With {.Name = "dgvManageSAs", .Size = New Size(1100, pnlContent.Height - 160), .Location = New Point(40, 135), .BackgroundColor = Color.FromArgb(26, 26, 46), .BorderStyle = BorderStyle.None, .GridColor = Color.FromArgb(45, 45, 69), .Anchor = AnchorStyles.Top Or AnchorStyles.Bottom Or AnchorStyles.Left Or AnchorStyles.Right}
        dgv.DefaultCellStyle.BackColor = Color.FromArgb(26, 26, 46) : dgv.DefaultCellStyle.ForeColor = Color.White : dgv.DefaultCellStyle.SelectionBackColor = Color.FromArgb(241, 196, 15) : dgv.DefaultCellStyle.SelectionForeColor = Color.FromArgb(15, 15, 26)
        dgv.DefaultCellStyle.Font = New Font("Segoe UI", 9.5) : dgv.ColumnHeadersDefaultCellStyle.BackColor = Color.FromArgb(18, 18, 32) : dgv.ColumnHeadersDefaultCellStyle.ForeColor = Color.FromArgb(241, 196, 15)
        dgv.ColumnHeadersDefaultCellStyle.Font = New Font("Segoe UI", 9.5, FontStyle.Bold) : dgv.EnableHeadersVisualStyles = False : dgv.RowHeadersVisible = False
        dgv.AutoSizeColumnsMode = DataGridViewAutoSizeColumnsMode.Fill : dgv.AllowUserToAddRows = False : dgv.ReadOnly = True : dgv.SelectionMode = DataGridViewSelectionMode.FullRowSelect
        AddHandler dgv.DataError, AddressOf dgv_DataError : pnlContent.Controls.Add(dgv)

        AddHandler btnSearch.Click, Sub(s, ev) LoadManageSAs(txtSearch, dgv)
        AddHandler btnReset.Click, Sub(s, ev) ResetSAPassword(dgv)
        AddHandler btnEdit.Click, Sub(s, ev) EditSAUser(txtSearch, dgv)
        AddHandler btnTerm.Click, Sub(s, ev) TerminateSA(txtSearch, dgv)

        LoadManageSAs(txtSearch, dgv)
    End Sub

    Private Sub LoadManageSAs(txtSearch As TextBox, dgv As DataGridView)
        Try
            Dim st = txtSearch.Text.Trim()
            If st = "Search SA..." Then st = ""
            Dim sql = "SELECT user_id, student_id, username, full_name, email, lab_assigned, status, created_at FROM users WHERE role='sa'"
            Dim p As New Dictionary(Of String, Object)
            If Not String.IsNullOrWhiteSpace(st) Then
                sql &= " AND (username LIKE @s OR full_name LIKE @s OR email LIKE @s OR student_id LIKE @s)"
                p.Add("@s", "%" & st & "%")
            End If
            sql &= " ORDER BY created_at DESC"

            Dim dt = DbHelper.ExecuteDataTable(sql, p)
            dgv.DataSource = dt

            dgv.Columns("user_id").HeaderText = "ID" : dgv.Columns("user_id").Width = 45
            dgv.Columns("student_id").HeaderText = "Student ID" : dgv.Columns("student_id").Width = 110
            dgv.Columns("username").HeaderText = "Username" : dgv.Columns("full_name").HeaderText = "Full Name"
            dgv.Columns("email").HeaderText = "Email" : dgv.Columns("lab_assigned").HeaderText = "Assigned Lab"
            dgv.Columns("status").HeaderText = "Status" : dgv.Columns("status").Width = 85
            dgv.Columns("created_at").HeaderText = "Registered"

            For Each r As DataGridViewRow In dgv.Rows
                Dim stVal = r.Cells("status").Value.ToString().ToLower()
                Select Case stVal
                    Case "approved" : r.Cells("status").Style.ForeColor = Color.FromArgb(0, 184, 148)
                    Case "pending" : r.Cells("status").Style.ForeColor = Color.FromArgb(241, 196, 15)
                    Case "rejected" : r.Cells("status").Style.ForeColor = Color.FromArgb(255, 118, 117)
                    Case "terminated" : r.Cells("status").Style.ForeColor = Color.FromArgb(149, 165, 166) : r.DefaultCellStyle.BackColor = Color.FromArgb(32, 25, 25)
                End Select
            Next
        Catch ex As Exception
            MessageBox.Show("Error loading SAs: " & ex.Message, "Error", MessageBoxButtons.OK, MessageBoxIcon.Error)
        End Try
    End Sub

    Private Sub ResetSAPassword(dgv As DataGridView)
        If dgv.CurrentRow Is Nothing Then MessageBox.Show("Please select a Student Assistant first.", "Notice", MessageBoxButtons.OK, MessageBoxIcon.Information) : Return
        Dim uid = Convert.ToInt32(dgv.CurrentRow.Cells("user_id").Value), uname = dgv.CurrentRow.Cells("username").Value.ToString()
        If dgv.CurrentRow.Cells("status").Value.ToString().ToLower() = "terminated" Then
            MessageBox.Show("Cannot reset password for terminated accounts.", "Blocked", MessageBoxButtons.OK, MessageBoxIcon.Warning) : Return
        End If

        Dim pw = InputBox("Enter new password for '" & uname & "':", "Reset SA Password", "pass123")
        If Not String.IsNullOrWhiteSpace(pw) AndAlso pw.Length >= 4 Then
            Try
                ' Hash password using SHA256 / BCrypt
                Dim hashedPw = DbHelper.HashPassword(pw)
                Dim p As New Dictionary(Of String, Object) From {{"@pw", hashedPw}, {"@uid", uid}}
                DbHelper.ExecuteNonQuery("UPDATE users SET password=@pw WHERE user_id=@uid", p)
                MessageBox.Show("Password for '" & uname & "' successfully reset!", "Success", MessageBoxButtons.OK, MessageBoxIcon.Information)
            Catch ex As Exception
                MessageBox.Show("Error resetting password: " & ex.Message, "Error", MessageBoxButtons.OK, MessageBoxIcon.Error)
            End Try
        End If
    End Sub

    Private Sub EditSAUser(txtSearch As TextBox, dgv As DataGridView)
        If dgv.CurrentRow Is Nothing Then MessageBox.Show("Please select an SA first.") : Return
        Dim uid = Convert.ToInt32(dgv.CurrentRow.Cells("user_id").Value)
        Dim cName = dgv.CurrentRow.Cells("full_name").Value.ToString()
        Dim cEmail = dgv.CurrentRow.Cells("email").Value.ToString()
        Dim cLab = dgv.CurrentRow.Cells("lab_assigned").Value.ToString()

        Dim ef = New Form() With {.Text = "Edit Student Assistant", .Size = New Size(460, 360), .StartPosition = FormStartPosition.CenterParent, .FormBorderStyle = FormBorderStyle.FixedDialog, .MaximizeBox = False, .MinimizeBox = False, .BackColor = Color.FromArgb(26, 26, 46)}
        ef.Controls.Add(New Label() With {.Text = "✏️  Edit Student Assistant", .Font = New Font("Segoe UI", 13, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(400, 28), .Location = New Point(25, 18)})
        ef.Controls.Add(New Label() With {.Text = "Full Name:", .Font = New Font("Segoe UI", 9.5), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(100, 20), .Location = New Point(25, 55)})
        Dim tn = New TextBox() With {.Text = cName, .Font = New Font("Segoe UI", 10.5), .Size = New Size(390, 32), .Location = New Point(25, 78), .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .BorderStyle = BorderStyle.FixedSingle}
        ef.Controls.Add(tn)

        ef.Controls.Add(New Label() With {.Text = "Email Address:", .Font = New Font("Segoe UI", 9.5), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(100, 20), .Location = New Point(25, 120)})
        Dim te = New TextBox() With {.Text = cEmail, .Font = New Font("Segoe UI", 10.5), .Size = New Size(390, 32), .Location = New Point(25, 143), .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .BorderStyle = BorderStyle.FixedSingle}
        ef.Controls.Add(te)

        ef.Controls.Add(New Label() With {.Text = "Assigned Lab Station:", .Font = New Font("Segoe UI", 9.5), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(150, 20), .Location = New Point(25, 185)})
        Dim tl = New TextBox() With {.Text = cLab, .Font = New Font("Segoe UI", 10.5), .Size = New Size(390, 32), .Location = New Point(25, 208), .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .BorderStyle = BorderStyle.FixedSingle}
        ef.Controls.Add(tl)

        Dim bs = New Button() With {.Text = "💾 Save Changes", .Font = New Font("Segoe UI", 10, FontStyle.Bold), .Size = New Size(190, 38), .Location = New Point(25, 260), .BackColor = Color.FromArgb(0, 184, 148), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        bs.FlatAppearance.BorderSize = 0 : ef.Controls.Add(bs)
        AddHandler bs.Click, Sub(s, ev)
                                 Try
                                     Dim p As New Dictionary(Of String, Object) From {{"@n", tn.Text.Trim()}, {"@e", te.Text.Trim()}, {"@l", tl.Text.Trim()}, {"@uid", uid}}
                                     DbHelper.ExecuteNonQuery("UPDATE users SET full_name=@n, email=@e, lab_assigned=@l WHERE user_id=@uid", p)
                                     ef.Close()
                                     LoadManageSAs(txtSearch, dgv)
                                 Catch ex As Exception
                                     MessageBox.Show("Error updating SA: " & ex.Message, "Error", MessageBoxButtons.OK, MessageBoxIcon.Error)
                                 End Try
                             End Sub

        Dim bc = New Button() With {.Text = "Cancel", .Font = New Font("Segoe UI", 10), .Size = New Size(190, 38), .Location = New Point(225, 260), .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        bc.FlatAppearance.BorderSize = 0 : ef.Controls.Add(bc) : AddHandler bc.Click, Sub(s, ev) ef.Close()

        ef.ShowDialog()
    End Sub

    Private Sub TerminateSA(txtSearch As TextBox, dgv As DataGridView)
        If dgv.CurrentRow Is Nothing Then MessageBox.Show("Please select an SA first.") : Return
        If dgv.CurrentRow.Cells("status").Value.ToString().ToLower() = "terminated" Then MessageBox.Show("This SA is already terminated.") : Return
        Dim uid = Convert.ToInt32(dgv.CurrentRow.Cells("user_id").Value), fname = dgv.CurrentRow.Cells("full_name").Value.ToString()

        If MessageBox.Show("Are you sure you want to TERMINATE SA '" & fname & "'? They will not be able to clock in.", "Confirm Termination", MessageBoxButtons.YesNo, MessageBoxIcon.Warning) = DialogResult.Yes Then
            Try
                Dim p As New Dictionary(Of String, Object) From {{"@uid", uid}}
                DbHelper.ExecuteNonQuery("UPDATE users SET status='terminated' WHERE user_id=@uid", p)
                LoadManageSAs(txtSearch, dgv)
            Catch ex As Exception
                MessageBox.Show("Error terminating SA: " & ex.Message, "Error", MessageBoxButtons.OK, MessageBoxIcon.Error)
            End Try
        End If
    End Sub

    ' ==================== 3. MANAGE ADMINS ====================
    Private Sub btnMenuManageAdmin_Click(sender As Object, e As EventArgs) Handles btnMenuManageAdmin.Click
        ShowManageAdminPanel()
        SetActiveMenu(btnMenuManageAdmin)
    End Sub

    Private Sub ShowManageAdminPanel()
        pnlContent.Controls.Clear()
        pnlContent.Controls.Add(New Label() With {.Text = "🛡️  Manage Administrators", .Font = New Font("Segoe UI", 22, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(1100, 45), .Location = New Point(40, 25)})
        pnlContent.Controls.Add(New Label() With {.Text = "Configure administrator credentials and account status", .Font = New Font("Segoe UI", 10), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(1100, 25), .Location = New Point(40, 75)})

        Dim bea = New Button() With {.Text = "✏️ Edit Admin", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .Size = New Size(130, 36), .Location = New Point(40, 110), .BackColor = Color.FromArgb(52, 152, 219), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        bea.FlatAppearance.BorderSize = 0 : pnlContent.Controls.Add(bea)

        Dim bta = New Button() With {.Text = "🚫 Terminate", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .Size = New Size(130, 36), .Location = New Point(180, 110), .BackColor = Color.FromArgb(192, 57, 43), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        bta.FlatAppearance.BorderSize = 0 : pnlContent.Controls.Add(bta)

        Dim dgv = New DataGridView() With {.Name = "dgvManageAdmins", .Size = New Size(1100, pnlContent.Height - 190), .Location = New Point(40, 160), .BackgroundColor = Color.FromArgb(26, 26, 46), .BorderStyle = BorderStyle.None, .GridColor = Color.FromArgb(45, 45, 69), .Anchor = AnchorStyles.Top Or AnchorStyles.Bottom Or AnchorStyles.Left Or AnchorStyles.Right}
        dgv.DefaultCellStyle.BackColor = Color.FromArgb(26, 26, 46) : dgv.DefaultCellStyle.ForeColor = Color.White : dgv.DefaultCellStyle.SelectionBackColor = Color.FromArgb(241, 196, 15) : dgv.DefaultCellStyle.SelectionForeColor = Color.FromArgb(15, 15, 26)
        dgv.DefaultCellStyle.Font = New Font("Segoe UI", 9.5) : dgv.ColumnHeadersDefaultCellStyle.BackColor = Color.FromArgb(18, 18, 32) : dgv.ColumnHeadersDefaultCellStyle.ForeColor = Color.FromArgb(241, 196, 15)
        dgv.ColumnHeadersDefaultCellStyle.Font = New Font("Segoe UI", 9.5, FontStyle.Bold) : dgv.EnableHeadersVisualStyles = False : dgv.RowHeadersVisible = False
        dgv.AutoSizeColumnsMode = DataGridViewAutoSizeColumnsMode.Fill : dgv.AllowUserToAddRows = False : dgv.ReadOnly = True : dgv.SelectionMode = DataGridViewSelectionMode.FullRowSelect
        AddHandler dgv.DataError, AddressOf dgv_DataError : pnlContent.Controls.Add(dgv)

        AddHandler bea.Click, Sub(s, ev) EditAdminUser(dgv)
        AddHandler bta.Click, Sub(s, ev) TerminateAdminUser(dgv)
        LoadManageAdmins(dgv)
    End Sub

    Private Sub LoadManageAdmins(dgv As DataGridView)
        Try
            Dim dt = DbHelper.ExecuteDataTable("SELECT user_id, username, full_name, email, status, created_at FROM users WHERE role='admin' ORDER BY created_at DESC")
            dgv.DataSource = dt
            dgv.Columns("user_id").HeaderText = "ID" : dgv.Columns("user_id").Width = 50
            dgv.Columns("username").HeaderText = "Username" : dgv.Columns("full_name").HeaderText = "Full Name"
            dgv.Columns("email").HeaderText = "Email" : dgv.Columns("status").HeaderText = "Status" : dgv.Columns("status").Width = 90
            dgv.Columns("created_at").HeaderText = "Created"

            For Each r As DataGridViewRow In dgv.Rows
                Dim uid = Convert.ToInt32(r.Cells("user_id").Value)
                Dim st = r.Cells("status").Value.ToString().ToLower()
                If st = "approved" Then
                    r.Cells("status").Style.ForeColor = Color.FromArgb(0, 184, 148)
                Else
                    r.Cells("status").Style.ForeColor = Color.FromArgb(149, 165, 166)
                End If
                If uid = GlobalUser.UserID Then
                    r.Cells("username").Value = r.Cells("username").Value.ToString() & " (You)"
                    r.DefaultCellStyle.BackColor = Color.FromArgb(30, 38, 32)
                End If
            Next
        Catch ex As Exception
            MessageBox.Show("Error loading admins: " & ex.Message, "Error", MessageBoxButtons.OK, MessageBoxIcon.Error)
        End Try
    End Sub

    Private Sub EditAdminUser(dgv As DataGridView)
        If dgv.CurrentRow Is Nothing Then MessageBox.Show("Please select an administrator first.") : Return
        Dim uid = Convert.ToInt32(dgv.CurrentRow.Cells("user_id").Value)
        Dim cName = dgv.CurrentRow.Cells("full_name").Value.ToString()
        Dim cEmail = dgv.CurrentRow.Cells("email").Value.ToString()

        Dim ef = New Form() With {.Text = "Edit Administrator", .Size = New Size(450, 340), .StartPosition = FormStartPosition.CenterParent, .FormBorderStyle = FormBorderStyle.FixedDialog, .MaximizeBox = False, .MinimizeBox = False, .BackColor = Color.FromArgb(26, 26, 46)}
        ef.Controls.Add(New Label() With {.Text = "✏️  Edit Administrator", .Font = New Font("Segoe UI", 13, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(400, 28), .Location = New Point(25, 18)})
        ef.Controls.Add(New Label() With {.Text = "Full Name:", .Font = New Font("Segoe UI", 9.5), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(100, 20), .Location = New Point(25, 55)})
        Dim tn = New TextBox() With {.Text = cName, .Font = New Font("Segoe UI", 10.5), .Size = New Size(380, 32), .Location = New Point(25, 78), .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .BorderStyle = BorderStyle.FixedSingle}
        ef.Controls.Add(tn)

        ef.Controls.Add(New Label() With {.Text = "Email Address:", .Font = New Font("Segoe UI", 9.5), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(100, 20), .Location = New Point(25, 120)})
        Dim te = New TextBox() With {.Text = cEmail, .Font = New Font("Segoe UI", 10.5), .Size = New Size(380, 32), .Location = New Point(25, 143), .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .BorderStyle = BorderStyle.FixedSingle}
        ef.Controls.Add(te)

        Dim br = New Button() With {.Text = "🔑 Reset PW", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .Size = New Size(180, 38), .Location = New Point(25, 200), .BackColor = Color.FromArgb(241, 196, 15), .ForeColor = Color.FromArgb(15, 15, 26), .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        br.FlatAppearance.BorderSize = 0 : ef.Controls.Add(br)
        AddHandler br.Click, Sub(s, ev)
                                 Dim pw = InputBox("Enter new admin password:", "Reset Password", "admin123")
                                 If Not String.IsNullOrWhiteSpace(pw) AndAlso pw.Length >= 4 Then
                                     Dim p As New Dictionary(Of String, Object) From {{"@pw", DbHelper.HashPassword(pw)}, {"@uid", uid}}
                                     DbHelper.ExecuteNonQuery("UPDATE users SET password=@pw WHERE user_id=@uid", p)
                                     MessageBox.Show("Password reset successful!")
                                 End If
                             End Sub

        Dim bs = New Button() With {.Text = "💾 Save", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .Size = New Size(180, 38), .Location = New Point(225, 200), .BackColor = Color.FromArgb(0, 184, 148), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        bs.FlatAppearance.BorderSize = 0 : ef.Controls.Add(bs)
        AddHandler bs.Click, Sub(s, ev)
                                 Dim p As New Dictionary(Of String, Object) From {{"@n", tn.Text.Trim()}, {"@e", te.Text.Trim()}, {"@uid", uid}}
                                 DbHelper.ExecuteNonQuery("UPDATE users SET full_name=@n, email=@e WHERE user_id=@uid", p)
                                 ef.Close()
                                 LoadManageAdmins(dgv)
                             End Sub
        ef.ShowDialog()
    End Sub

    Private Sub TerminateAdminUser(dgv As DataGridView)
        If dgv.CurrentRow Is Nothing Then MessageBox.Show("Please select an administrator first.") : Return
        Dim uid = Convert.ToInt32(dgv.CurrentRow.Cells("user_id").Value), uname = dgv.CurrentRow.Cells("username").Value.ToString()
        If uid = GlobalUser.UserID Then MessageBox.Show("Security safeguard: You cannot terminate your own administrator account!", "Protected", MessageBoxButtons.OK, MessageBoxIcon.Stop) : Return

        If MessageBox.Show("Are you sure you want to terminate admin '" & uname & "'?", "Confirm", MessageBoxButtons.YesNo, MessageBoxIcon.Warning) = DialogResult.Yes Then
            Dim p As New Dictionary(Of String, Object) From {{"@uid", uid}}
            DbHelper.ExecuteNonQuery("UPDATE users SET status='terminated' WHERE user_id=@uid", p)
            LoadManageAdmins(dgv)
        End If
    End Sub

    ' ==================== 4. ATTENDANCE RECORDS ====================
    Private Sub btnMenuAttendance_Click(sender As Object, e As EventArgs) Handles btnMenuAttendance.Click
        ShowAttendancePanel()
        SetActiveMenu(btnMenuAttendance)
    End Sub

    Private Sub ShowAttendancePanel()
        pnlContent.Controls.Clear()
        pnlContent.Controls.Add(New Label() With {.Text = "📊  Master Attendance Records", .Font = New Font("Segoe UI", 22, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(1100, 45), .Location = New Point(40, 25)})

        pnlContent.Controls.Add(New Label() With {.Text = "From:", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(45, 22), .Location = New Point(40, 85)})
        Dim dtpStart = New DateTimePicker() With {.Font = New Font("Segoe UI", 10), .Size = New Size(170, 30), .Location = New Point(90, 82), .Format = DateTimePickerFormat.Short, .Value = New DateTime(DateTime.Now.Year, DateTime.Now.Month, 1)}
        pnlContent.Controls.Add(dtpStart)

        pnlContent.Controls.Add(New Label() With {.Text = "To:", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(30, 22), .Location = New Point(280, 85)})
        Dim dtpEnd = New DateTimePicker() With {.Font = New Font("Segoe UI", 10), .Size = New Size(170, 30), .Location = New Point(315, 82), .Format = DateTimePickerFormat.Short, .Value = DateTime.Now}
        pnlContent.Controls.Add(dtpEnd)

        Dim btnFilter = New Button() With {.Text = "🔍 Filter", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .Size = New Size(100, 32), .Location = New Point(505, 81), .BackColor = Color.FromArgb(0, 184, 148), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        btnFilter.FlatAppearance.BorderSize = 0 : pnlContent.Controls.Add(btnFilter)

        Dim btnEdit = New Button() With {.Text = "✏️ Edit Record", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .Size = New Size(130, 32), .Location = New Point(615, 81), .BackColor = Color.FromArgb(241, 196, 15), .ForeColor = Color.FromArgb(15, 15, 26), .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        btnEdit.FlatAppearance.BorderSize = 0 : pnlContent.Controls.Add(btnEdit)

        Dim dgv = New DataGridView() With {.Name = "dgvAllAttendance", .Size = New Size(1100, pnlContent.Height - 160), .Location = New Point(40, 130), .BackgroundColor = Color.FromArgb(26, 26, 46), .BorderStyle = BorderStyle.None, .GridColor = Color.FromArgb(45, 45, 69), .Anchor = AnchorStyles.Top Or AnchorStyles.Bottom Or AnchorStyles.Left Or AnchorStyles.Right}
        dgv.DefaultCellStyle.BackColor = Color.FromArgb(26, 26, 46) : dgv.DefaultCellStyle.ForeColor = Color.White : dgv.DefaultCellStyle.SelectionBackColor = Color.FromArgb(241, 196, 15) : dgv.DefaultCellStyle.SelectionForeColor = Color.FromArgb(15, 15, 26)
        dgv.DefaultCellStyle.Font = New Font("Segoe UI", 9.5) : dgv.ColumnHeadersDefaultCellStyle.BackColor = Color.FromArgb(18, 18, 32) : dgv.ColumnHeadersDefaultCellStyle.ForeColor = Color.FromArgb(241, 196, 15)
        dgv.ColumnHeadersDefaultCellStyle.Font = New Font("Segoe UI", 9.5, FontStyle.Bold) : dgv.EnableHeadersVisualStyles = False : dgv.RowHeadersVisible = False
        dgv.AutoSizeColumnsMode = DataGridViewAutoSizeColumnsMode.Fill : dgv.AllowUserToAddRows = False : dgv.ReadOnly = True : dgv.SelectionMode = DataGridViewSelectionMode.FullRowSelect
        AddHandler dgv.DataError, AddressOf dgv_DataError : pnlContent.Controls.Add(dgv)

        AddHandler btnFilter.Click, Sub(s, ev) LoadAllAttendance(dtpStart, dtpEnd, dgv)
        AddHandler btnEdit.Click, Sub(s, ev) EditAttendanceRecord(dtpStart, dtpEnd, dgv)
        LoadAllAttendance(dtpStart, dtpEnd, dgv)
    End Sub

    Private Sub LoadAllAttendance(dtpStart As DateTimePicker, dtpEnd As DateTimePicker, dgv As DataGridView)
        Try
            Dim sql = "SELECT a.record_id, a.date, a.clock_in_time, a.clock_out_time, a.session_type, a.status, a.auto_closed, a.admin_edited, u.full_name, u.username FROM attendance_records a INNER JOIN users u ON a.user_id=u.user_id WHERE a.date BETWEEN @s AND @e ORDER BY a.date DESC, u.full_name ASC, a.clock_in_time ASC"
            Dim p As New Dictionary(Of String, Object) From {{"@s", dtpStart.Value.ToString("yyyy-MM-dd")}, {"@e", dtpEnd.Value.ToString("yyyy-MM-dd")}}
            Dim dt = DbHelper.ExecuteDataTable(sql, p)

            dt.Columns.Add("total_hours", GetType(String))
            For Each r In dt.Rows
                r("total_hours") = CalculateHours(r("clock_in_time"), r("clock_out_time"))
            Next
            dgv.DataSource = dt

            dgv.Columns("record_id").HeaderText = "ID" : dgv.Columns("record_id").Width = 45
            dgv.Columns("date").HeaderText = "Date" : dgv.Columns("date").Width = 85
            dgv.Columns("full_name").HeaderText = "SA Name" : dgv.Columns("username").HeaderText = "Username"
            dgv.Columns("clock_in_time").HeaderText = "Clock In" : dgv.Columns("clock_out_time").HeaderText = "Clock Out"
            dgv.Columns("session_type").HeaderText = "Session" : dgv.Columns("session_type").Width = 65
            dgv.Columns("total_hours").HeaderText = "Total Hours" : dgv.Columns("total_hours").Width = 85
            dgv.Columns("status").HeaderText = "Status" : dgv.Columns("status").Width = 70
            dgv.Columns("auto_closed").HeaderText = "Auto-Closed" : dgv.Columns("auto_closed").Width = 80
            dgv.Columns("admin_edited").HeaderText = "Edited" : dgv.Columns("admin_edited").Width = 55

            For Each r As DataGridViewRow In dgv.Rows
                Dim sess = r.Cells("session_type").Value.ToString()
                If sess = "AM" Then
                    r.Cells("session_type").Style.ForeColor = Color.FromArgb(253, 203, 110)
                Else
                    r.Cells("session_type").Style.ForeColor = Color.FromArgb(129, 178, 255)
                End If

                If r.Cells("status").Value.ToString().ToLower() = "present" Then
                    r.Cells("status").Style.ForeColor = Color.FromArgb(0, 184, 148)
                End If

                If Not IsDBNull(r.Cells("auto_closed").Value) AndAlso Convert.ToBoolean(r.Cells("auto_closed").Value) Then
                    r.Cells("auto_closed").Value = "⚠ Yes"
                    r.Cells("auto_closed").Style.ForeColor = Color.FromArgb(241, 196, 15)
                Else
                    r.Cells("auto_closed").Value = "No"
                End If

                If Not IsDBNull(r.Cells("admin_edited").Value) AndAlso Convert.ToBoolean(r.Cells("admin_edited").Value) Then
                    r.Cells("admin_edited").Value = "✏️"
                    r.Cells("admin_edited").Style.ForeColor = Color.FromArgb(0, 184, 148)
                Else
                    r.Cells("admin_edited").Value = ""
                End If
            Next
        Catch ex As Exception
            MessageBox.Show("Error loading attendance: " & ex.Message, "Error", MessageBoxButtons.OK, MessageBoxIcon.Error)
        End Try
    End Sub

    Private Sub EditAttendanceRecord(dtpStart As DateTimePicker, dtpEnd As DateTimePicker, dgv As DataGridView)
        If dgv.CurrentRow Is Nothing Then MessageBox.Show("Please select an attendance entry first.") : Return
        Dim rid = Convert.ToInt32(dgv.CurrentRow.Cells("record_id").Value)
        Dim cIn = dgv.CurrentRow.Cells("clock_in_time").Value.ToString()
        Dim cOut = dgv.CurrentRow.Cells("clock_out_time").Value.ToString()

        Dim ef = New Form() With {.Text = "Edit Attendance Record", .Size = New Size(480, 380), .StartPosition = FormStartPosition.CenterParent, .FormBorderStyle = FormBorderStyle.FixedDialog, .MaximizeBox = False, .MinimizeBox = False, .BackColor = Color.FromArgb(26, 26, 46)}
        ef.Controls.Add(New Label() With {.Text = "✏️  Edit Record #" & rid, .Font = New Font("Segoe UI", 13, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(440, 28), .Location = New Point(25, 18)})
        ef.Controls.Add(New Label() With {.Text = "Clock In (HH:mm):", .Font = New Font("Segoe UI", 9.5), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(150, 20), .Location = New Point(25, 60)})
        Dim ti = New TextBox() With {.Text = cIn, .Font = New Font("Segoe UI", 11), .Size = New Size(180, 32), .Location = New Point(25, 82), .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .BorderStyle = BorderStyle.FixedSingle}
        ef.Controls.Add(ti)

        ef.Controls.Add(New Label() With {.Text = "Clock Out (HH:mm):", .Font = New Font("Segoe UI", 9.5), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(150, 20), .Location = New Point(235, 60)})
        Dim to_ = New TextBox() With {.Text = cOut, .Font = New Font("Segoe UI", 11), .Size = New Size(180, 32), .Location = New Point(235, 82), .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .BorderStyle = BorderStyle.FixedSingle}
        ef.Controls.Add(to_)

        ef.Controls.Add(New Label() With {.Text = "Status:", .Font = New Font("Segoe UI", 9.5), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(100, 20), .Location = New Point(25, 130)})
        Dim cs = New ComboBox() With {.Font = New Font("Segoe UI", 10.5), .Size = New Size(180, 32), .Location = New Point(25, 152), .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .DropDownStyle = ComboBoxStyle.DropDownList}
        cs.Items.AddRange({"present", "absent", "late"}) : cs.SelectedIndex = 0 : ef.Controls.Add(cs)

        ef.Controls.Add(New Label() With {.Text = "Audit Notes:", .Font = New Font("Segoe UI", 9.5), .ForeColor = Color.FromArgb(160, 160, 184), .Size = New Size(100, 20), .Location = New Point(235, 130)})
        Dim tn = New TextBox() With {.Font = New Font("Segoe UI", 10.5), .Size = New Size(180, 60), .Location = New Point(235, 152), .Multiline = True, .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .BorderStyle = BorderStyle.FixedSingle}
        ef.Controls.Add(tn)

        Dim bs = New Button() With {.Text = "💾 Save Changes", .Font = New Font("Segoe UI", 10, FontStyle.Bold), .Size = New Size(190, 38), .Location = New Point(25, 260), .BackColor = Color.FromArgb(0, 184, 148), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        bs.FlatAppearance.BorderSize = 0 : ef.Controls.Add(bs)
        AddHandler bs.Click, Sub(s, ev)
                                 Try
                                     Dim p As New Dictionary(Of String, Object) From {
                                         {"@ci", ti.Text.Trim()},
                                         {"@co", to_.Text.Trim()},
                                         {"@st", cs.SelectedItem.ToString()},
                                         {"@nt", tn.Text.Trim()},
                                         {"@rid", rid}
                                     }
                                     DbHelper.ExecuteNonQuery("UPDATE attendance_records SET clock_in_time=@ci, clock_out_time=@co, status=@st, notes=@nt, admin_edited=1 WHERE record_id=@rid", p)
                                     ef.Close()
                                     LoadAllAttendance(dtpStart, dtpEnd, dgv)
                                 Catch ex As Exception
                                     MessageBox.Show("Error saving record: " & ex.Message, "Error", MessageBoxButtons.OK, MessageBoxIcon.Error)
                                 End Try
                             End Sub

        Dim bc = New Button() With {.Text = "Cancel", .Font = New Font("Segoe UI", 10), .Size = New Size(190, 38), .Location = New Point(225, 260), .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        bc.FlatAppearance.BorderSize = 0 : ef.Controls.Add(bc) : AddHandler bc.Click, Sub(s, ev) ef.Close()
        ef.ShowDialog()
    End Sub

    ' ==================== 5. AUTOMATED DTR GENERATION & PRINT ====================
    Private Sub btnMenuDTR_Click(sender As Object, e As EventArgs) Handles btnMenuDTR.Click
        ShowDTRPanel()
        SetActiveMenu(btnMenuDTR)
    End Sub

    Private Sub ShowDTRPanel()
        pnlContent.Controls.Clear()
        pnlContent.Controls.Add(New Label() With {.Text = "📋  Generate Automated DTR Report", .Font = New Font("Segoe UI", 22, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(1100, 45), .Location = New Point(40, 25)})

        Dim fc = New Panel() With {.Size = New Size(1100, 110), .Location = New Point(40, 80), .BackColor = Color.FromArgb(26, 26, 46)}
        pnlContent.Controls.Add(fc)

        fc.Controls.Add(New Label() With {.Text = "Select SA:", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(80, 25), .Location = New Point(25, 20)})
        Dim cmbSA = New ComboBox() With {.Font = New Font("Segoe UI", 10.5), .Size = New Size(280, 32), .Location = New Point(110, 17), .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .DropDownStyle = ComboBoxStyle.DropDownList}
        fc.Controls.Add(cmbSA)

        fc.Controls.Add(New Label() With {.Text = "Month:", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(60, 25), .Location = New Point(410, 20)})
        Dim cmbM = New ComboBox() With {.Font = New Font("Segoe UI", 10.5), .Size = New Size(150, 32), .Location = New Point(475, 17), .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .DropDownStyle = ComboBoxStyle.DropDownList}
        cmbM.Items.AddRange({"January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"})
        cmbM.SelectedIndex = DateTime.Now.Month - 1 : fc.Controls.Add(cmbM)

        Dim cmbY = New ComboBox() With {.Font = New Font("Segoe UI", 10.5), .Size = New Size(100, 32), .Location = New Point(640, 17), .BackColor = Color.FromArgb(35, 35, 55), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .DropDownStyle = ComboBoxStyle.DropDownList}
        For y = 2023 To DateTime.Now.Year : cmbY.Items.Add(y.ToString()) : Next
        cmbY.SelectedItem = DateTime.Now.Year.ToString() : fc.Controls.Add(cmbY)

        Dim bg = New Button() With {.Text = "📋 Generate", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .Size = New Size(130, 35), .Location = New Point(25, 60), .BackColor = Color.FromArgb(241, 196, 15), .ForeColor = Color.FromArgb(15, 15, 26), .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        bg.FlatAppearance.BorderSize = 0 : fc.Controls.Add(bg)

        Dim bp = New Button() With {.Text = "🖨️ Print Form 48", .Font = New Font("Segoe UI", 9.5, FontStyle.Bold), .Size = New Size(150, 35), .Location = New Point(170, 60), .BackColor = Color.FromArgb(52, 152, 219), .ForeColor = Color.White, .FlatStyle = FlatStyle.Flat, .Cursor = Cursors.Hand}
        bp.FlatAppearance.BorderSize = 0 : fc.Controls.Add(bp)

        Dim dgv = New DataGridView() With {.Name = "dgvAdminDTR", .Size = New Size(1100, pnlContent.Height - 260), .Location = New Point(40, 205), .BackgroundColor = Color.FromArgb(26, 26, 46), .BorderStyle = BorderStyle.None, .GridColor = Color.FromArgb(45, 45, 69), .Anchor = AnchorStyles.Top Or AnchorStyles.Bottom Or AnchorStyles.Left Or AnchorStyles.Right}
        dgv.DefaultCellStyle.BackColor = Color.FromArgb(26, 26, 46) : dgv.DefaultCellStyle.ForeColor = Color.White : dgv.DefaultCellStyle.SelectionBackColor = Color.FromArgb(241, 196, 15) : dgv.DefaultCellStyle.SelectionForeColor = Color.FromArgb(15, 15, 26)
        dgv.DefaultCellStyle.Font = New Font("Segoe UI", 9.5) : dgv.ColumnHeadersDefaultCellStyle.BackColor = Color.FromArgb(18, 18, 32) : dgv.ColumnHeadersDefaultCellStyle.ForeColor = Color.FromArgb(241, 196, 15)
        dgv.ColumnHeadersDefaultCellStyle.Font = New Font("Segoe UI", 9.5, FontStyle.Bold) : dgv.EnableHeadersVisualStyles = False : dgv.RowHeadersVisible = False
        dgv.AutoSizeColumnsMode = DataGridViewAutoSizeColumnsMode.Fill : dgv.AllowUserToAddRows = False : dgv.ReadOnly = True
        AddHandler dgv.DataError, AddressOf dgv_DataError : pnlContent.Controls.Add(dgv)

        Dim lt = New Label() With {.Text = "", .Font = New Font("Segoe UI", 12, FontStyle.Bold), .ForeColor = Color.White, .Size = New Size(1100, 30), .Location = New Point(40, pnlContent.Height - 45), .TextAlign = ContentAlignment.MiddleCenter, .Anchor = AnchorStyles.Bottom Or AnchorStyles.Left Or AnchorStyles.Right}
        pnlContent.Controls.Add(lt)

        AddHandler bg.Click, Sub(s, ev) GenerateAdminDTR(cmbSA, cmbM, cmbY, dgv, lt)
        AddHandler bp.Click, Sub(s, ev) PrintDTR(dgv, cmbSA, cmbM, cmbY, lt)
        LoadSAList(cmbSA)
    End Sub

    Private Sub LoadSAList(cmbSA As ComboBox)
        Try
            Dim dt = DbHelper.ExecuteDataTable("SELECT user_id, full_name FROM users WHERE role='sa' AND status='approved' ORDER BY full_name")
            cmbSA.Items.Clear()
            cmbSA.DisplayMember = "Text"
            cmbSA.ValueMember = "Value"
            For Each r In dt.Rows
                cmbSA.Items.Add(New With {.Text = r("full_name").ToString(), .Value = Convert.ToInt32(r("user_id"))})
            Next
            If cmbSA.Items.Count > 0 Then cmbSA.SelectedIndex = 0
        Catch ex As Exception
            MessageBox.Show("Error loading SA list: " & ex.Message, "Error", MessageBoxButtons.OK, MessageBoxIcon.Error)
        End Try
    End Sub

    Private Sub GenerateAdminDTR(cmbSA As ComboBox, cmbM As ComboBox, cmbY As ComboBox, dgv As DataGridView, lt As Label)
        If cmbSA.SelectedItem Is Nothing Then Return
        Try
            Dim sa = cmbSA.SelectedItem, m = cmbM.SelectedIndex + 1, y = Convert.ToInt32(cmbY.SelectedItem)
            Dim p As New Dictionary(Of String, Object) From {{"@uid", sa.Value}, {"@m", m}, {"@y", y}}
            Dim sql = "SELECT date, clock_in_time, clock_out_time, session_type, status, auto_closed FROM attendance_records WHERE user_id=@uid AND MONTH(date)=@m AND YEAR(date)=@y ORDER BY date, clock_in_time"
            Dim dt = DbHelper.ExecuteDataTable(sql, p)

            dt.Columns.Add("total_hours", GetType(String))
            For Each r In dt.Rows
                r("total_hours") = CalculateHours(r("clock_in_time"), r("clock_out_time"))
            Next

            dgv.DataSource = dt
            dgv.Columns("date").HeaderText = "Date"
            dgv.Columns("clock_in_time").HeaderText = "Clock In"
            dgv.Columns("clock_out_time").HeaderText = "Clock Out"
            dgv.Columns("session_type").HeaderText = "Session"
            dgv.Columns("status").HeaderText = "Status"
            dgv.Columns("auto_closed").HeaderText = "Auto-Closed"
            dgv.Columns("total_hours").HeaderText = "Total Hours"

            lt.Text = "DTR Summary - " & sa.Text & " | " & cmbM.SelectedItem.ToString() & " " & y
        Catch ex As Exception
            MessageBox.Show("Error generating DTR: " & ex.Message, "Error", MessageBoxButtons.OK, MessageBoxIcon.Error)
        End Try
    End Sub

    Private Sub PrintDTR(dgv As DataGridView, cmbSA As ComboBox, cmbMonth As ComboBox, cmbYear As ComboBox, lblTotal As Label)
        If dgv.Rows.Count = 0 Then
            MessageBox.Show("No attendance data found to print. Please generate the DTR first.", "No Data", MessageBoxButtons.OK, MessageBoxIcon.Warning)
            Return
        End If

        ' Calculate total minutes
        Dim totalMinutes As Double = 0
        For Each row As DataGridViewRow In dgv.Rows
            If row.IsNewRow Then Continue For
            Dim hoursStr = row.Cells("total_hours").Value.ToString()
            If hoursStr <> "--:--" Then
                Dim parts = hoursStr.Split(":"c)
                If parts.Length = 2 Then
                    Dim hrs = 0, mins = 0
                    If Integer.TryParse(parts(0), hrs) AndAlso Integer.TryParse(parts(1), mins) Then
                        totalMinutes += hrs * 60 + mins
                    End If
                End If
            End If
        Next

        Dim totalHrs = Math.Floor(totalMinutes / 60)
        Dim totalMins = totalMinutes Mod 60
        Dim totalHoursFormatted = totalHrs.ToString("00") & ":" & totalMins.ToString("00")

        Dim pd As New PrintDocument()
        pd.DefaultPageSettings.PaperSize = New PaperSize("Letter", 850, 1100)

        AddHandler pd.PrintPage, Sub(s, ev)
                                     Dim tf = New Font("Segoe UI", 14, FontStyle.Bold)
                                     Dim hf = New Font("Segoe UI", 9.5, FontStyle.Bold)
                                     Dim bf = New Font("Segoe UI", 9)
                                     Dim totalFont = New Font("Segoe UI", 10, FontStyle.Bold)

                                     Dim y = 40
                                     Dim titleText = "CAMIGUIN POLYTECHNIC STATE COLLEGE"
                                     Dim ts = ev.Graphics.MeasureString(titleText, tf)
                                     ev.Graphics.DrawString(titleText, tf, Brushes.Black, CSng((ev.PageBounds.Width - ts.Width) / 2), y)
                                     y += 26

                                     Dim subLab = "COMPUTER LABORATORY - DAILY TIME RECORD"
                                     Dim sls = ev.Graphics.MeasureString(subLab, hf)
                                     ev.Graphics.DrawString(subLab, hf, Brushes.DarkBlue, CSng((ev.PageBounds.Width - sls.Width) / 2), y)
                                     y += 24

                                     Dim subtitleText = "Student Assistant: " & cmbSA.Text & " | Period: " & cmbMonth.Text & " " & cmbYear.SelectedItem.ToString()
                                     Dim ss = ev.Graphics.MeasureString(subtitleText, bf)
                                     ev.Graphics.DrawString(subtitleText, bf, Brushes.Black, CSng((ev.PageBounds.Width - ss.Width) / 2), y)
                                     y += 30

                                     Dim cd = 100, ci = 120, co = 120, csess = 80, cst = 80, ch = 90
                                     Dim tw = cd + ci + co + csess + cst + ch
                                     Dim tx = CSng((ev.PageBounds.Width - tw) / 2)

                                     ev.Graphics.FillRectangle(Brushes.LightGray, tx, y, tw, 22)
                                     Dim cx = tx
                                     ev.Graphics.DrawString("Date", hf, Brushes.Black, cx + 10, y + 3) : cx += cd
                                     ev.Graphics.DrawString("Clock In", hf, Brushes.Black, cx + 10, y + 3) : cx += ci
                                     ev.Graphics.DrawString("Clock Out", hf, Brushes.Black, cx + 10, y + 3) : cx += co
                                     ev.Graphics.DrawString("Session", hf, Brushes.Black, cx + 10, y + 3) : cx += csess
                                     ev.Graphics.DrawString("Status", hf, Brushes.Black, cx + 10, y + 3) : cx += cst
                                     ev.Graphics.DrawString("Rendered", hf, Brushes.Black, cx + 10, y + 3)
                                     y += 26

                                     For Each row As DataGridViewRow In dgv.Rows
                                         If row.IsNewRow Then Continue For
                                         cx = tx
                                         Dim dv = row.Cells("date").Value.ToString()
                                         Dim d As DateTime
                                         If DateTime.TryParse(dv, d) Then dv = d.ToString("M/d/yyyy")
                                         ev.Graphics.DrawString(dv, bf, Brushes.Black, cx + 10, y) : cx += cd
                                         ev.Graphics.DrawString(row.Cells("clock_in_time").Value.ToString(), bf, Brushes.Black, cx + 10, y) : cx += ci
                                         ev.Graphics.DrawString(row.Cells("clock_out_time").Value.ToString(), bf, Brushes.Black, cx + 10, y) : cx += co
                                         ev.Graphics.DrawString(row.Cells("session_type").Value.ToString(), bf, Brushes.Black, cx + 10, y) : cx += csess
                                         ev.Graphics.DrawString(row.Cells("status").Value.ToString(), bf, Brushes.Black, cx + 10, y) : cx += cst
                                         ev.Graphics.DrawString(row.Cells("total_hours").Value.ToString(), bf, Brushes.Black, cx + 10, y)
                                         y += 22
                                         ev.Graphics.DrawLine(Pens.LightGray, tx, y - 2, tx + tw, y - 2)
                                         If y > 980 Then
                                             ev.HasMorePages = True
                                             Return
                                         End If
                                     Next

                                     y += 15
                                     Dim totalText = "TOTAL HOURS FOR THE MONTH: " & totalHoursFormatted
                                     Dim totalSize = ev.Graphics.MeasureString(totalText, totalFont)
                                     ev.Graphics.DrawString(totalText, totalFont, Brushes.DarkGreen, tx + tw - totalSize.Width, y)

                                     y += 45
                                     ev.Graphics.DrawString("Verified by: ____________________________________", bf, Brushes.Black, tx, y)
                                     y += 18
                                     ev.Graphics.DrawString("Computer Laboratory In-Charge / Supervisor", bf, Brushes.Gray, tx + 80, y)
                                 End Sub

        Dim pp As New PrintPreviewDialog() With {.Document = pd, .WindowState = FormWindowState.Maximized}
        pp.ShowDialog()
    End Sub

    Private Sub btnMenuClockIn_Click(sender As Object, e As EventArgs) Handles btnMenuClockIn.Click
        GoToClockForm()
    End Sub

    Private Sub btnMenuLogout_Click(sender As Object, e As EventArgs) Handles btnMenuLogout.Click
        Logout()
    End Sub
End Class
